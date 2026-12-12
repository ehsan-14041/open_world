"""Offline diagnostic. Never load local credentials or change the deployed scorer."""
import json
import os
from pathlib import Path
import shutil
import subprocess
import tempfile

HERE = Path(__file__).resolve().parent
SOURCE = HERE.parents[1] / 'deploy/world'
# These labels belong exclusively to the archived scenario. Modes were chosen post hoc.
FLOORS = ['اشتغال توسعه‌دهندگان', 'درآمد شرکت‌های نرم‌افزاری',
          'دسترسی کسب‌وکارهای کوچک', 'ظرفیت آموزشی دانشگاه‌ها']
CEILINGS = ['نیاز به بازآموزی', 'تمرکز بازار']


def replay():
    model = json.loads((HERE / 'fixtures/create.json').read_text(encoding='utf8'))
    names = [name for name, _ in model['nodes']]
    cases = [
        ('no_reviews', [], [], [], (57, 6, 0, 104.2)),
        ('original', [0, 5, 10, 15], [], [], (57, 9, 6, 116.942)),
        ('without_portfolio', [0, 10, 15], [], [], (57, 7, 2, 108.876)),
        ('employment_floor', [0, 5, 10, 15], FLOORS[:1], [], (55, 7, 3, 122.942)),
        ('directional', [0, 5, 10, 15], FLOORS, CEILINGS, (51, 5, 2, 121.779)),
    ]
    with tempfile.TemporaryDirectory() as work:
        for path in SOURCE.glob('*.php'):
            if path.name != 'config.php':
                shutil.copyfile(path, Path(work) / path.name)
        scorer = Path(work) / 'generative.php'
        source = scorer.read_text(encoding='utf8')
        original = 'abs($values[$i]-$v)'
        if source.count(original) != 1:
            raise RuntimeError('Scorer changed. Review the experiment before replaying.')
        for name, turns, floors, ceilings, expected in cases:
            metric = original
            for labels, diff in [(floors, '$v-$values[$i]'), (ceilings, '$values[$i]-$v')]:
                if labels:
                    ids = [names.index(label) for label in labels]
                    metric = f'(in_array($i,{ids},true)?max(0,{diff}):{metric})'
            scorer.write_text(source.replace(original, metric), encoding='utf8')
            data = subprocess.check_output([os.environ.get('PHP_BIN', 'php'),
                                            str(HERE / 'replay.php'), work, *map(str, turns)])
            result = json.loads(data)
            actual = (result['wait'], len(result['idle']), result['tail'], result['values'][0])
            if actual != expected:
                raise RuntimeError(f'{name} regression: {actual} vs {expected}')
            print(name, json.dumps(result, ensure_ascii=False))


if __name__ == '__main__':
    replay()
