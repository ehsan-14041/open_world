"""Transactional, deterministic three-turn succession scenario."""
import json
import os
import sqlite3
from contextlib import contextmanager
from copy import deepcopy
from pathlib import Path
from uuid import uuid4

CARDS = {
    "readiness": ("آمادگی جانشین", ["نامزد مشخصی نیست", "چند نامزد در بررسی‌اند", "جانشین آماده است"]),
    "agreement": ("توافق هیئت‌مدیره", ["اختلاف جدی", "توافق نسبی", "توافق کامل"]),
    "handover": ("فرصت تحویل کار", ["خروج فوری", "یک هفته", "یک ماه"]),
}
DAYS = [0, 1, 3, 7]
STATUS = {"vacant": "نامشخص", "interim": "سرپرست موقت", "permanent": "مدیرعامل دائمی"}
QUESTION = "آیا تا پایان روز هفتم مدیرعامل دائمی معرفی می‌شود؟"


@contextmanager
def database():
    path = Path(os.environ.get("OPEN_WORLD_PLAY_DB", Path.home() / ".open-world" / "play.sqlite3"))
    path.parent.mkdir(parents=True, exist_ok=True)
    conn = sqlite3.connect(path, timeout=10)
    try:
        with conn:
            conn.execute("CREATE TABLE IF NOT EXISTS branches (id TEXT PRIMARY KEY, data TEXT NOT NULL)")
            conn.execute("BEGIN IMMEDIATE")
            yield conn
    finally:
        conn.close()


def load(conn, branch):
    row = conn.execute("SELECT data FROM branches WHERE id=?", (branch,)).fetchone()
    if not row:
        raise ValueError("شاخه پیدا نشد.")
    return json.loads(row[0])


def save(conn, data):
    conn.execute("INSERT INTO branches VALUES (?,?) ON CONFLICT(id) DO UPDATE SET data=excluded.data",
                 (data["id"], json.dumps(data, ensure_ascii=False)))
    return data


def apply(cards, changes):
    for key, value in changes.items():
        if key not in CARDS or type(value) is not int or value not in range(3):
            raise ValueError("مقدار کارت باید یکی از سه گزینهٔ تعریف‌شده باشد.")
    cards.update(changes)


def start_scenario(readiness: int = 1, agreement: int = 1, handover: int = 0, prediction: str = "unsure"):
    """Start the hypothetical NVIDIA succession game. Card levels are 0, 1 or 2."""
    if prediction not in ("yes", "no", "unsure"):
        raise ValueError("حدس آغازین نامعتبر است.")
    cards = {}
    apply(cards, dict(readiness=readiness, agreement=agreement, handover=handover))
    branch = uuid4().hex
    initial = {"turn": 0, "day": 0, "cards": cards, "status": "vacant",
               "event": "استعفای مدیرعامل اعلام شد.", "why": "نقطهٔ شروع فرضی بازی.",
               "evidence": [], "action": "none"}
    with database() as conn:
        return save(conn, {"id": branch, "root": branch, "parent": None, "fork_turn": None,
                           "question": QUESTION, "prediction": prediction, "history": [initial]})


def get_scenario(branch: str):
    """Resume a saved branch. Includes the original assumptions and every turn."""
    with database() as conn:
        return load(conn, branch)


def advance_turn(branch: str, expected_turn: int, action: str = "observe"):
    """Play one turn. Actions: observe or call_vote. Use the current turn as expected_turn."""
    if action not in ("observe", "call_vote"):
        raise ValueError("حرکت نامعتبر است.")
    with database() as conn:
        data = load(conn, branch)
        previous = data["history"][-1]
        turn = previous["turn"] + 1
        if expected_turn != turn - 1 or turn >= len(DAYS):
            raise ValueError("این دور بسته شده است. وضعیت را دوباره بخوانید.")
        cards = previous["cards"]
        status = previous["status"]
        # Explicit game rules. A vote can accelerate a decision, but cannot create consensus.
        eligible = cards["readiness"] == 2 or (cards["readiness"] == 1 and turn == 3)
        meeting = action == "call_vote" or turn >= (1 if cards["handover"] == 0 else 2)
        if status == "permanent":
            event, why = "مدیرعامل دائمی در سمت خود ماند.", "انتصاب دور قبل همچنان معتبر است."
        elif eligible and cards["agreement"] == 2 and meeting:
            status = "permanent"
            event, why = "هیئت‌مدیره جانشین دائمی معرفی کرد.", "نامزد آماده، توافق کامل و امکان رأی‌گیری فراهم بود."
        elif status == "vacant" and (cards["handover"] == 0 or turn == 3 and cards["handover"] == 1):
            status = "interim"
            event, why = "سرپرست موقت تعیین شد.", "فرصت تحویل تمام شد و شرایط انتصاب دائمی فراهم نبود."
        elif action == "call_vote":
            event, why = "درخواست رأی‌گیری به انتصاب نرسید.", "آمادگی نامزد یا توافق هیئت‌مدیره کافی نبود."
        else:
            event, why = "انتصاب تازه‌ای اعلام نشد.", "طبق فرض‌های این شاخه شرایط تصمیم تازه فراهم نشده است."
        data["history"].append(dict(turn=turn, day=DAYS[turn], cards=cards, status=status,
                                    event=event, why=why, evidence=[], action=action))
        return save(conn, data)


def fork_scenario(branch: str, turn: int, factor: str, value: int):
    """Copy the timeline through turn and change one assumption for subsequent turns."""
    with database() as conn:
        source = load(conn, branch)
        if turn not in range(len(source["history"])) or turn >= len(DAYS) - 1:
            raise ValueError("یک دور پیش از پایان بازی را انتخاب کنید.")
        data = deepcopy(source)
        data["history"] = data["history"][:turn + 1]
        cards = data["history"][-1]["cards"]
        if cards.get(factor) == value:
            raise ValueError("برای شاخهٔ تازه یک مقدار متفاوت انتخاب کنید.")
        apply(cards, {factor: value})
        data.update(id=uuid4().hex, parent=branch, fork_turn=turn)
        return save(conn, data)


def compare_branches(left: str, right: str):
    """Compare assumptions, player actions and outcomes at matching turns of the same game."""
    with database() as conn:
        a, b = load(conn, left), load(conn, right)
    if left == right or a["root"] != b["root"]:
        raise ValueError("دو شاخهٔ متفاوت از یک بازی را انتخاب کنید.")
    changes, first = [], None
    for x, y in zip(a["history"], b["history"]):
        factors = {k: [x["cards"][k], y["cards"][k]] for k in CARDS if x["cards"][k] != y["cards"][k]}
        if x["status"] != y["status"] and first is None:
            first = x["turn"]
        changes.append(dict(turn=x["turn"], day=x["day"], factors=factors, actions=[x["action"], y["action"]],
                            status=[x["status"], y["status"]], reasons=[x["why"], y["why"]]))
    return dict(first_status_difference=first, turns=[len(a["history"])-1, len(b["history"])-1], rows=changes)


def add_evidence(branch: str, expected_turn: int, note: str, source: str):
    """Attach a sourced observation to this turn. Changing a hypothesis requires an explicit fork."""
    if not note.strip() or not source.strip() or max(len(note), len(source)) > 1500:
        raise ValueError("متن و منبع شاهد را وارد کنید (هرکدام تا ۱۵۰۰ نویسه).")
    with database() as conn:
        data = load(conn, branch)
        current = data["history"][-1]
        if current["turn"] != expected_turn:
            raise ValueError("دور عوض شده است.")
        item = {"note": note.strip(), "source": source.strip()}
        if item not in current["evidence"]:
            current["evidence"].append(item)
        return save(conn, data)
