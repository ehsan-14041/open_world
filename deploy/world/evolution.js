let evolve=false;
function evItem(item){
 const d=item.data;
 switch(item.kind){
 case 'actor':return t('بازیگر جدید','New actor')+' · '+esc(d.name)+' — '+esc(d.intent)+' · '+d.options.map(x=>esc(x[0])).join(' / ');
 case 'action':return t('کنش جدید','New action')+' · '+gwActorName(d[0])+' · '+esc(d[1][0])+' · '+t('هزینه ','Cost ')+d[1][1]+' · '+d[1][3].map(([n,dir,size])=>gwName(n)+' '+signed((dir==='up'?1:-1)*({tiny:1,small:3,medium:6,large:10})[size])).join(' / ');
 case 'factor':return t('عامل جدید','New factor')+' · '+gwName(d[2])+' ↦ '+esc(d[0])+' ('+d[1]+') ↦ '+gwName(d[4])+' · '+signed(d[3])+' / '+signed(d[5])+' · '+t('تأخیر ','Lag ')+d[6];
 case 'event':return t('رخداد فرضی','Hypothetical shock')+' · '+esc(d[0])+' · '+gwName(d[1])+' '+signed(d[2])+' · '+d[3]+t(' دوره بعد',' periods later');
 case 'assumption':{
  const [a,b,v]=universe.edges[d[0]];
  return t('بازنگری رابطه','Revised link')+' · '+gwName(a)+' ↦ '+gwName(b)+' <bdi>'+(item.before??v)+' → '+d[1]+'</bdi>'}
 }
}
function evPanel(w,latest){
 let past=[...(w.evolution||[])].reverse(),diff=w.record?.review_delta;
 return (past.length?detail(t('تغییرات جهان','World changes')+' · '+past.length,(diff?'<div class="box">'+t('تفاوت این دوره با اجرای همان انتخاب‌های دستی بدون بازبینی جدید','Difference vs the same manual picks without this review')+'<p>'+diff.map((v,i)=>v?gwName(i)+' '+signed(v):'').filter(Boolean).join(' · ').replace(/^$/,t('هنوز اختلاف عددی دیده نمی‌شود.','No immediate difference.'))+'</p></div>':'')+past.map(r=>'<div class="line"><small>'+gwWhen(r.turn)+' · '+esc(r.provider)+' · '+(r.automatic?t('خودکار','Automatic'):t('انتخاب شما','Manual'))+'</small><p>'+esc(r.summary)+'</p>'+r.items.map(item=>'<div class="flow">'+evItem(item)+'<br><small>'+esc(item.reason)+'</small></div>').join('')+'</div>').join(''),past[0].turn>=w.turn-1):'')+
 (latest&&home.storyReady?panel('<div class="spread"><h3>'+t('بازبینی جهان پیش از اجرا','Review before advancing')+'</h3>'+(w.turn===w.last_review_turn?'<span class="tag">'+t('این دوره بازبینی شد','Reviewed this period')+'</span>':btn('gwDiscover',t('کشف بازیگر · یک درخواست پولی','Find stakeholder · one paid call'))+btn('gwReview',t('بررسی پیشنهادها · یک درخواست','Review proposals · one call')) )+'</div><small>'+t('مدل عوامل جاافتاده، بازیگران، کنش‌ها، فرض‌ها و رویدادهای احتمالی را بررسی می‌کند. پیشنهادها فرضی‌اند.','Review missing factors, actors, actions, assumptions and possible events. Suggestions are hypotheses.')+'</small><div id="evPreview"></div>'):'')
}
async function evManual(k,base){
 const box=$('evPreview');
 if(k==='gwReview'||k==='gwDiscover'){
  const r=await api(k==='gwDiscover'?'world_discover':'world_review',base);box.dataset.token=r.proposal;
  box.innerHTML='<div class="box">'+esc(r.summary)+'</div>'+r.items.map((item,i)=>'<label class="live line"><input type="checkbox" class="proposalItem" value="'+i+'">'+evItem(item)+'<br><small>'+esc(item.reason)+'</small></label>').join('')+(r.items.length?btn('gwApply',t('اعمال موارد انتخابی در شاخهٔ جدید','Apply selected changes in a branch'),'primary'):'');
  return;
 }
 const accept=[...box.querySelectorAll('input:checked')].map(e=>+e.value);
 if(!accept.length)throw Error(t('حداقل یک تغییر انتخاب کن.','Select at least one change.'));
 const picks=Object.entries(chosen).map(([a,o])=>[+a,o,universe.actors[a].options.length===o]);
 const x=await api('world_apply_review',{...base,proposal:box.dataset.token,accept});
 live=false;evolve=false;await gwShow(x);
 for(const [a,i,wait] of picks)chosen[a]=wait?x.actors[a].options.length:i;
 gwSelectUI()
}
