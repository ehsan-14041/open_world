'use strict';
let declaredPlan=null;
function stEditor(w,a,i,input,modes){
 const nodes=w.nodes.map((n,k)=>[k,n]);
 const [node,op,level,g]=a.priority?.length?a.priority:['none','gte',120,a.goals[0]];
 const [target,value,mode='exact',hi=value]=g;
 return detail(t('تغییر موقت هدف','Temporary goal'),'<p>'+t('در آغاز هر دوره اگر شرط برقرار باشد، فقط این هدف دنبال می‌شود.','When the condition holds at the start of a period, only this goal applies.')+'</p><div class="dygrid">'+
 sel('stN'+i,t('اگر شاخص','When'),[['none',t('غیرفعال','Disabled')],...nodes],node)+
 sel('stO'+i,t('شرط','Condition'),[['gte','≥'],['lte','≤']],op)+
 input('stL'+i,t('آستانه','Threshold'),level)+
 sel('stT'+i,t('هدف موقت','Temporary goal'),nodes,target)+
 sel('stM'+i,t('نوع هدف','Goal type'),modes,mode)+
 input('stV'+i,t('مقدار یا کف','Value or lower bound'),value)+
 input('stU'+i,t('سقف فقط برای بازه','Upper bound for ranges only'),hi)+'</div>',!!a.priority?.length);
}
function stRead(i,val){
 if($('stN'+i).value==='none')return [];
 const m=$('stM'+i).value;
 return [val('stN'+i),$('stO'+i).value,val('stL'+i),[val('stT'+i),val('stV'+i),m,...(m==='range'?[val('stU'+i)]:[])]];
}
function stInfo(menu){
 const pick=menu.items[chosen[menu.actor]??menu.recommended];
 return '<div class="box">'+(menu.priority_active?'<strong>'+t('هدف موقت فعال است','Temporary goal active')+'</strong><br>':'')+
 t('هزینهٔ فرصت صبر','Cost of waiting')+' · '+num(menu.wait_cost)+'<br>'+t('هزینهٔ فرصت انتخاب فعلی','Current choice opportunity cost')+' · '+num(pick.opportunity_cost)+
 '<br><small>'+t('اختلاف امتیاز با بهترین گزینهٔ قابل اجرا در این افق، با احتساب هزینه و ریسک.','Score gap to the best affordable option over this horizon, including costs and risk.')+'</small></div>';
}
function stPanel(w){
 const r=w.record||{},s=w.signals||[];
 return (r.priority_changes?.length?'<p>'+t('تغییر وضعیت هدف موقت','Temporary goal changed')+' · '+r.priority_changes.map(gwActorName).join(' / ')+'</p>':'')+
 (r.announced?'<small>'+t('تصمیم‌های دستی پیش از اجرا به دیگران اعلام شدند.','Manual decisions were announced before action.')+'</small>':'')+
 (s.length?detail(t('چه کسی ممکن است جا افتاده باشد؟','Who could be missing?'),'<p>'+t('این شاخص‌ها هدف مستقیم هیچ بازیگری نیستند. اعداد، تغییر اخیر و تغییر مورد انتظار در صورت صبر همه را نشان می‌دهند.','No active goal covers these indices. Recent change and projected change if all wait are shown.')+'</p>'+s.map(x=>'<div>'+gwName(x.node)+' · '+signed(x.last)+' / '+signed(x.projected)+'</div>').join('')):'');
}
function stPlanPanel(w){
 if(!Object.keys(chosen).length)return '';
 const p=declaredPlan;
 return '<div class="box">'+(p?'<strong>'+t('تصمیم‌ها پیش از اجرا اعلام می‌شوند','Choices will be announced')+'</strong>'+
 (p.changed.map(c=>'<div>'+gwActorName(c.actor)+' · '+esc(c.before)+' → '+esc(c.after)+'</div>').join('')||'<p>'+t('پاسخ این دوره تغییر نکرد.','No change this period.')+'</p>')+
 '<small>'+t('تفاوت با تصمیم هم‌زمان، پیش از بازبینی احتمالی مدل','Difference vs simultaneous decisions before optional AI review')+'</small><p>'+
 p.announced.map((v,i)=>v!==p.simultaneous[i]?gwName(i)+' '+signed(v-p.simultaneous[i]):'').filter(Boolean).join(' / ')+'</p>'+btn('gwSilent',t('بازگشت به تصمیم هم‌زمان','Use simultaneous decisions')):
 '<p>'+t('تصمیم‌ها هم‌زمان‌اند. می‌توانی اول انتخاب‌هایت را به بازیگرهای خودکار اعلام کنی. با تغییر انتخاب، اعلام لغو می‌شود.','Decisions are simultaneous. Announce manual choices to automatic actors first, or keep them private. Changing a choice resets this.')+'</p>'+btn('gwAnnounce',t('اعلام تصمیم و محاسبهٔ دوباره','Announce and recalculate')))+'</div>';
}
async function stAnnounce(base){
 declaredPlan=await api('world_plan',{...base,choices:Object.entries(chosen).map(([i,j])=>[+i,j])});
 gwSelectUI();
}
async function stOutlook(base){
 const i=activeActor,menu=(declaredPlan?.menus??universe.menus)[i],option=chosen[i]??menu.recommended;
 const peers=Object.entries(chosen).filter(([k])=>+k!==i).map(([k,v])=>[+k,v]);
 const r=await api('world_outlook',{...base,actor:i,option,peers,announce:!!declaredPlan});
 $('stResult').innerHTML='<div class="box"><p>'+t('مسیر اول با انتخاب فعلی شروع می‌شود و همه از دورهٔ بعد دوباره تصمیم می‌گیرند. در مسیر دوم فقط این بازیگر همیشه صبر می‌کند. بدون بازبینی مدل.','First path starts with the current choice and everyone replans next period. In the second path this actor always waits. No AI review.')+'</p>'+
 r.plan.map((row,k)=>'<div class="line"><strong>'+gwWhen(row.turn)+'</strong> · '+esc(row.actions[i])+'<br>'+t('منابع در دو مسیر','Budgets in both paths')+' · '+row.budgets[i]+' / '+r.idle[k].budgets[i]+(row.switches.length?'<br>'+t('تغییر هدف در مسیر اول','Goal change in plan')+' · '+row.switches.map(gwActorName).join(' / '):'')+'</div>').join('')+
 '<div class="scroll"><table><tr><th>'+gwWhen(r.plan.at(-1).turn)+'</th><th>'+t('مسیر اول','Plan')+'</th><th>'+t('صبر','Idle')+'</th><th>Δ</th></tr>'+
 r.delta.map((v,k)=>'<tr><td>'+gwName(k)+'</td><td>'+num(r.plan.at(-1).values[k])+'</td><td>'+num(r.idle.at(-1).values[k])+'</td><td>'+signed(v)+'</td></tr>').join('')+'</table></div></div>';
}
