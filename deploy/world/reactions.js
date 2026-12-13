'use strict';
function rxPanel(m){
 const i=m.actor,j=chosen[i]??m.recommended;
 const name=k=>esc(m.items[k].name);
 const changed=m.passive_pick!==m.recommended;
 const info=changed?t('با فرض صبر دیگران، پیشنهاد موتور این بود','If peers waited, the recommendation would be')+' · '+name(m.passive_pick):'';
 return '<div class="box"><strong>'+t('واکنش دیگران','Peer responses')+'</strong> · '+(universe.responses?t('فعال','On'):t('فقط پیش‌نمایش','Preview only'))+
 ((universe.horizon||1)<2?'<p>'+t('در قواعد جهان، افق تصمیم را دست‌کم دو دوره بگذار.','Set a horizon of at least two in World rules.')+'</p>':
 '<p>'+info+'</p>'+sel('rxChoice',t('کنش آزمایشی در برابر صبر','Compare with waiting'),m.items.filter(x=>x.available&&Object.keys(x.effects).length).map(x=>[x.index,x.name]),j)+
 (m.items.some(x=>x.available&&Object.keys(x.effects).length)?btn('gwRx',t('مقایسه بدون ثبت','Compare without saving')):'<p>'+t('منابع کافی نیست.','No affordable action.')+'</p>')+
 '<div id="rxOut" aria-live="polite"></div>')+'</div>';
}
async function rxShow(base){
 const i=activeActor,j=+$('rxChoice').value,out=$('rxOut');
 const peers=Object.entries(chosen).filter(([a])=>+a!==i).map(([a,b])=>[+a,b]);
 const r=await api('world_reactions',{...base,actor:i,option:j,peers});
 if(!out.isConnected||+$('rxChoice').value!==j)return;
 const name=(a,p)=>esc(universe.menus[a].items[p].name);
 out.innerHTML='<p>'+t('در دورهٔ اول فقط کنش آزمایشی و انتخاب‌های دستی دیگران اجرا می‌شوند. بعد، بازیگر اصلی صبر می‌کند و بقیه هر بار برای یک دوره تصمیم می‌گیرند.','First step uses the tested action and manual peer picks. Then the focal actor waits and others plan one step at a time.')+'</p>'+
 '<h3>'+t('تغییر واکنش‌ها','Changed responses')+'</h3>'+
 (r.changed_responses.map(c=>'<div class="line">'+gwWhen(c.turn)+' · '+gwActorName(c.actor)+'<br>'+t('با کنش','With action')+' · '+name(c.actor,c.with_action)+'<br>'+t('با صبر','With waiting')+' · '+name(c.actor,c.with_wait)+'</div>').join('')||t('انتخاب دیگران در دو مسیر یکسان بود.','Peers made the same choices.'))+
 '<div class="scroll"><table><tr><th>'+gwWhen(r.trial.at(-1).turn)+'</th><th>'+name(i,j)+'</th><th>'+t('صبر','Wait')+'</th><th>Δ</th></tr>'+
 r.delta.map((v,k)=>'<tr><td>'+gwName(k)+'</td><td>'+num(r.trial.at(-1).values[k])+'</td><td>'+num(r.control.at(-1).values[k])+'</td><td>'+signed(v)+'</td></tr>').join('')+'</table></div>'+
 detail(t('انتخاب‌ها به تفکیک دوره','Choices by period'),r.trial.map((s,k)=>'<h3>'+gwWhen(s.turn)+'</h3>'+s.picks.map((p,a)=>'<div class="line">'+gwActorName(a)+' · '+name(a,p)+' / '+name(a,r.control[k].picks[a])+'</div>').join('')).join(''));
}
async function rxDemo(lang){
 const title=t('رقابت دو فروشگاه','Two competing shops');
 const prompt=t('آیا تبلیغ برای سهم بازار بهتر از حفظ مشتری‌هاست؟','Should a shop advertise for market share or focus on loyalty?');
 const model={title,unit:t('ماه','Month'),horizon:4,responses:true,
 context:t('فروشگاه دوم در صورت کاهش سهمش می‌تواند تخفیف بدهد. اثر تبلیغ را با صبر مقایسه کن.','The second shop can discount if its share falls. Compare advertising with waiting.'),
 nodes:[[t('سهم نسبی فروشگاه اول','First shop share index'),100],[t('وفاداری مشتری','Loyalty'),100],[t('هزینهٔ جذب مشتری','Acquisition cost'),100]],edges:[[0,2,.4,1]],
 actors:[
 {name:t('فروشگاه اول','First shop'),intent:t('رشد سهم و وفاداری','Grow share and loyalty'),belief:t('تبلیغ سریع اثر می‌کند','Ads work quickly'),budget:12,risk:6,flow:[1,1,0],goals:[[0,106,'min'],[1,103,'min']],options:[[t('تبلیغ','Advertise'),1,1,[[0,'up','medium']]],[t('باشگاه مشتریان','Loyalty club'),1,1,[[1,'up','small']]]]},
 {name:t('فروشگاه رقیب','Competitor'),intent:t('دفاع از سهم فعلی','Defend share'),belief:t('خریداران به قیمت حساس‌اند','Buyers respond to prices'),budget:10,risk:6,flow:[1,1,0],goals:[[0,100,'max']],options:[[t('تخفیف رقابتی','Price match'),2,1,[[0,'down','medium']]],[t('ارسال رایگان','Free delivery'),1,1,[[0,'down','small']]]]}
 ]};
 const x=await api('world_import',{lang,prompt,model});activeActor=0;live=evolve=false;return gwShow(x);
}
