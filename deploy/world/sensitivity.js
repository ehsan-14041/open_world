'use strict';
let snData=null;
function snOptions(w){
 const a=[];
 const add=(kind,index,label,v,min,max,r)=>a.push({key:kind+'-'+index,kind,index,label,v,min,max,r});
 w.edges.forEach(([x,y,c,d],i)=>{
  const link=(i+1)+' · '+w.nodes[x]+' → '+w.nodes[y];
  add('weight',i,t('ضریب ','Weight ')+link,c,-1,1,.25);
  add('delay',i,t('تأخیر ','Delay ')+link,d,1,5,1);
 });
 w.actors.forEach((actor,i)=>{
  const [inc,up]=actor.flow||[1,0];
  add('budget',i,t('منابع ','Budget ')+actor.name,actor.budget,0,100,5);
  add('income',i,t('درآمد ','Income ')+actor.name,inc,0,100,2);
  add('upkeep',i,t('هزینهٔ ثابت ','Upkeep ')+actor.name,up,0,100,2);
 });
 return a;
}
function snPanel(w){
 snData=null;
 const options=snOptions(w).map(o=>[o.key,o.label]);
 const input=(id,label,v)=>'<label>'+label+'<input id="'+id+'" required type="number" step="any" value="'+v+'"></label>';
 return '<div id="snBox">'+detail(t('تحلیل حساسیت · کدام فرض نتیجه را تغییر می‌دهد؟','Sensitivity · which assumptions change the outcome?'),
 '<p>'+t('یک تا سه فرض را با هم آزمایش کن. موتور هر دوره دوباره تصمیم می‌گیرد. انتخاب‌های دستی و بازبینی مدل در این آزمایش اعمال نمی‌شوند.','Test one to three assumptions together. Actors replan each period. Manual picks and AI reviews are excluded.')+'</p>'+
 '<div class="dygrid">'+sel('snTarget',t('شاخص نتیجه','Outcome'),w.nodes.map((n,i)=>[i,n]),w.edges[0][1])+sel('snTime',t('دوره تا ارزیابی','Periods to evaluate'),Array.from({length:12},(_,i)=>[i+1,i+1+' '+w.unit]),4)+input('snAt',t('آستانهٔ نتیجه ≥','Threshold ≥'),100)+'</div>'+
 btn('gwSnScan',t('پیدا کردن ضرایب حساس','Find sensitive links'))+'<small>'+t(' هر ضریب جداگانه تا ۰٫۲۵ واحد تغییر می‌کند. حداکثر سه ضریب اثرگذار جایگزین انتخاب‌های فرم می‌شوند.',' Each weight varies by up to 0.25. Up to three influential links replace form selections.')+'</small><div id="snScan" aria-live="polite"></div>'+
 [0,1,2].map(i=>'<section class="snAxis">'+sel('snKey'+i,t('فرض ','Assumption ')+(i+1),[['off',t('بدون انتخاب','None')],...options],['weight-0','delay-0','off'][i])+'<div id="snRange'+i+'"></div></section>').join('')+
 '<p><small>'+t('حدهای پیشنهادی صرفاً برای آزمایش‌اند. اثرهای قبلاً در صف تغییر نمی‌کنند. نتیجه فقط در محدودهٔ فرض‌های انتخابی معتبر است.','Default bounds are illustrative. Previously queued effects are unchanged. Results depend on the chosen ranges.')+'</small></p>'+btn('gwSnRun',t('آزمایش بدون ذخیره','Run without saving'),'primary')+'<div id="snResults" aria-live="polite"></div>')+'</div>';
}
function snBind(w){
 const root=$('snBox'),opts=snOptions(w);
 const reset=()=>{snData=null;$('snResults').innerHTML=''};
 root.oninput=e=>{if(!e.target.closest('#snResults')){reset();$('snScan').innerHTML=''}};
 for(let i=0;i<3;i++){
  const s=$('snKey'+i);
  s.onchange=()=>{
   reset();const o=opts.find(x=>x.key===s.value),b=$('snRange'+i);
   if(!o){b.innerHTML='';return}
   const f=(name,title,v)=>'<label>'+title+'<input type="number" id="sn'+name+i+'" step="'+(o.kind==='weight'?'any':1)+'" min="'+o.min+'" max="'+o.max+'" required value="'+v+'"></label>';
   b.innerHTML='<small>'+t('مقدار فعلی ','Current ')+o.v+'</small><div class="dygrid">'+f('Lo',t('پایین','Low'),Math.max(o.min,+(o.v-o.r).toFixed(10)))+f('Hi',t('بالا','High'),Math.min(o.max,+(o.v+o.r).toFixed(10)))+'<label>'+t('منشأ فرض (اختیاری)','Source (optional)')+'<input id="snSource'+i+'" maxlength="160"></label></div>';
  };
  s.onchange();
 }
}
function snNum(x){return Number(x.toFixed(3))}
function snShow(){
 const d=snData,w=universe,opts=snOptions(w);
 const label=a=>esc(opts.find(o=>o.kind===a.kind&&o.index===a.index).label);
 const end=k=>snNum(d.runs[k].end);
 const strongest=d.ranking[0].mean_span;
 const lines=d.ranking.map(row=>{
  const a=d.axes[row.axis];
  return '<div class="line"><strong>'+label(a)+'</strong><div class="spread"><bdi>'+a.levels.join(' / ')+'</bdi><b>'+row.mean_span+'</b></div><meter min="0" max="'+(strongest||1)+'" value="'+row.mean_span+'"></meter><small>'+t('بیشترین اختلاف ','Max spread ')+row.max_span+' · '+t('تغییر وضعیت آستانه ','Threshold flips ')+row.flips+' / '+row.groups+(a.source?' · '+esc(a.source):'')+'</small></div>';
 }).join('');
 $('snResults').innerHTML='<div class="box"><h3>'+gwName(d.target)+' · '+gwWhen(w.turn+d.periods)+'</h3><div class="snStats">'+[[t('کمترین','Lowest'),d.low],[t('پایه','Base'),d.baseline],[t('بیشترین','Highest'),d.high]].map(([n,k])=>'<div><small>'+n+'</small><strong>'+end(k)+'</strong></div>').join('')+'</div>'+
 '<p>'+d.runs.length+t(' مسیر فرضی · تعداد مسیرها احتمال وقوع نیست.',' scenarios · counts are not probabilities.')+'</p></div>'+
 '<h3>'+t('اثر فرض‌ها بر نتیجه','Influence on the outcome')+'</h3><p>'+t('عدد بزرگ‌تر یعنی میانگین فاصلهٔ بیشتری بین نتایج، وقتی سایر فرض‌ها ثابت‌اند.','Larger scores mean a wider average spread when other inputs are held fixed.')+'</p>'+lines+
 (strongest===0?'<p>'+t('در این افق و این بازه‌ها تفاوتی در نتیجهٔ نهایی دیده نشد.','No final difference in these ranges at this horizon.')+'</p>':'')+
 sel('snPick',t('بررسی مسیر','Inspect path'),d.runs.map((r,k)=>[k,(k===d.baseline?t('پایه','Base'):'#'+(k+1))+' · '+r.settings.map(x=>x[2]).join(' / ')+' → '+end(k)]),Math.abs(end(d.low)-end(d.baseline))>Math.abs(end(d.high)-end(d.baseline))?d.low:d.high)+
 '<div id="snDetail"></div>'+btn('gwSnExport',t('دریافت نتایج JSON','Download results JSON'));
 $('snPick').onchange=snDetail;snDetail();
}
function snDetail(){
 const d=snData,k=+$('snPick').value,r=d.runs[k],base=d.runs[d.baseline],w=universe;
 const changes=[];
 r.picks.forEach((p,s)=>p.forEach((j,i)=>{
  const orig=base.picks[s][i],m=w.menus[i];
  if(j!==orig)changes.push('<div class="line">'+gwWhen(w.turn+s+1)+' · '+gwActorName(i)+' · '+esc(m.items[orig].name)+' → '+esc(m.items[j].name)+'</div>');
 }));
 $('snDetail').innerHTML=r.settings.map(([kind,index,value])=>'<div class="line spread">'+esc(snOptions(w).find(o=>o.kind===kind&&o.index===index).label)+'<bdi>'+value+'</bdi></div>').join('')+'<div class="scroll"><table><tr><th>'+t('زمان','Time')+'</th><th>'+t('پایه','Base')+'</th><th>'+t('مسیر','Path')+'</th><th>Δ</th></tr>'+r.series.map((v,i)=>'<tr><td>'+gwWhen(w.turn+i)+'</td><td>'+snNum(base.series[i])+'</td><td>'+snNum(v)+'</td><td><bdi>'+snNum(v-base.series[i])+'</bdi></td></tr>').join('')+'</table></div>'+
 '<p>'+t('نتیجهٔ نهایی','Final')+' <bdi>'+snNum(r.end)+(r.meets?' ≥ ':' < ')+d.threshold+'</bdi></p>'+
 (changes.length?detail(t('تصمیم‌های متفاوت','Different decisions')+' · '+changes.length,changes.join('')):'')+
 (k===d.baseline?'':btn('gwSnFork',t('ساخت شاخه با این فرض‌ها از دورهٔ فعلی','Fork now with these assumptions'),'primary'));
}
async function snAction(k,base){
 if(k==='gwSnDemo'){
  const model={...snExample};
  model.horizon=4;model.responses=true;
  const w=await api('world_import',{model,lang:'fa',prompt:'بعد از افت ۹۰ درصدی هزینهٔ تولید نرم‌افزار، اشتغال توسعه‌دهندگان به کدام فرض‌ها حساس است؟'});
  activeActor=0;live=evolve=false;await gwShow(w);
  $('snTarget').value='0';$('snTime').value='6';
  $('snBox').querySelector('details').open=true;
  $('snBox').scrollIntoView({block:'start'});
  await snAction('gwSnScan',{id:w.id,revision:w.revision});
  if($('snKey0').value!=='off')await snAction('gwSnRun',{id:w.id,revision:w.revision});
  return;
 }
 if(k==='gwSnScan'){
  const target=+$('snTarget').value,periods=+$('snTime').value,box=$('snScan');
  let start=0,ranking=[];
  box.textContent='';
  do{
   const page=await api('world_screen',{...base,target,periods,start});
   if(!box.isConnected||target!==+$('snTarget').value||periods!==+$('snTime').value)return;
   ranking.push(...page.ranking);start=page.next;
  }while(start!==null);
  ranking.sort((a,b)=>b.span-a.span);
  const top=ranking.filter(x=>x.span>0).slice(0,3);
  if(top.length)for(let i=0;i<3;i++){
   const s=$('snKey'+i);s.value=top[i]?'weight-'+top[i].axis[1]:'off';s.onchange();
   if(top[i]){$('snLo'+i).value=top[i].axis[2];$('snHi'+i).value=top[i].axis[3]}
  }
  const opts=snOptions(universe);
  box.innerHTML='<div class="box">'+(top.length?t('فرض‌های پیشنهادی را پایین بررسی کن و آزمایش مشترک را اجرا کن.','Inspect the suggested bounds below and run the joint test.'):t('هیچ ضریبی به‌تنهایی نتیجهٔ نهایی را در این بازه تغییر نداد.','No single link changed the endpoint in these ranges.'))+
   detail(t('بررسی جداگانهٔ روابط','Individual links')+' · '+ranking.length,ranking.map(x=>'<div class="line spread">'+esc(opts.find(o=>o.key==='weight-'+x.axis[1]).label)+'<bdi>'+x.span+'</bdi></div>').join(''))+'</div>';
  return;
 }
 if(k==='gwSnRun'){
  const axes=[];
  for(let i=0;i<3;i++){
   const key=$('snKey'+i).value;if(key==='off')continue;
   const [kind,index]=key.split('-'),note=$('snSource'+i).value.trim();
   const row=[kind,+index,+$('snLo'+i).value,+$('snHi'+i).value];if(note)row.push(note);axes.push(row);
  }
  if(!axes.length||new Set(axes.map(a=>a[0]+a[1])).size!==axes.length)throw Error(t('یک تا سه فرض متفاوت انتخاب کن.','Select one to three distinct assumptions.'));
  for(const f of $('snBox').querySelectorAll('input[type=number]'))if(!f.reportValidity())return;
  const args={...base,axes,target:+$('snTarget').value,periods:+$('snTime').value,threshold:+$('snAt').value};
  const output=await api('world_sensitivity',args);
  if($('snBox')){snData=output;snShow()}return;
 }
 if(k==='gwSnFork'){
  const x=await api('world_variant',{...base,settings:snData.runs[+$('snPick').value].settings,commit:true});
  live=evolve=false;return gwShow(x);
 }
 const a=document.createElement('a');
 const data={...base,title:universe.title,turn:universe.turn,unit:universe.unit,nodes:universe.nodes,edges:universe.edges,menus:universe.menus.map(m=>({actor:universe.actors[m.actor].name,options:m.items.map(o=>o.name)})),...snData};
 a.href=URL.createObjectURL(new Blob([JSON.stringify(data,null,2)],{type:'application/json'}));a.download='sensitivity-'+base.id+'.json';a.click();setTimeout(()=>URL.revokeObjectURL(a.href),2000);
}

// Archived Persian Luna input from research/luna_world/fixtures/create.json.
const snExample={
  "title": "بازار نرم‌افزار پس از افت هزینه هوش مصنوعی",
  "unit": "هفته",
  "context": "پس از سه سال، هزینه تولید نرم‌افزار با کمک هوش مصنوعی ۹۰ درصد کمتر شده است. شاخص‌ها برآوردهای فرضی پس از این شوک‌اند؛ تفاوت‌های منطقه‌ای و پیامدهای بلندمدت خارج از مدل‌اند.",
  "nodes": [
    [
      "اشتغال توسعه‌دهندگان",
      85
    ],
    [
      "تقاضا برای نرم‌افزار",
      145
    ],
    [
      "نیاز به بازآموزی",
      155
    ],
    [
      "درآمد شرکت‌های نرم‌افزاری",
      120
    ],
    [
      "دسترسی کسب‌وکارهای کوچک",
      150
    ],
    [
      "ظرفیت آموزشی دانشگاه‌ها",
      110
    ],
    [
      "تمرکز بازار",
      130
    ]
  ],
  "edges": [
    [
      0,
      2,
      0.6,
      1
    ],
    [
      1,
      3,
      0.5,
      2
    ],
    [
      4,
      1,
      0.45,
      1
    ],
    [
      6,
      0,
      -0.5,
      2
    ],
    [
      5,
      2,
      -0.35,
      2
    ],
    [
      3,
      5,
      0.3,
      3
    ],
    [
      6,
      4,
      -0.25,
      2
    ],
    [
      0,
      1,
      0.2,
      1
    ]
  ],
  "actors": [
    {
      "name": "توسعه‌دهندگان",
      "intent": "حفظ فرصت‌های شغلی و دستمزد با منابع محدود برای بازآموزی",
      "belief": "کاهش هزینه تولید تقاضا را بالا برده، اما بخشی از وظایف پایه خودکار شده است.",
      "budget": 16,
      "risk": 5,
      "goals": [
        [
          0,
          115
        ],
        [
          2,
          130
        ]
      ],
      "options": [
        [
          "بازآموزی تخصصی",
          4,
          2,
          [
            [
              2,
              "up",
              "medium"
            ],
            [
              0,
              "up",
              "small"
            ]
          ]
        ],
        [
          "تشکیل شبکه حرفه‌ای",
          2,
          3,
          [
            [
              0,
              "up",
              "small"
            ],
            [
              3,
              "down",
              "small"
            ]
          ]
        ]
      ]
    },
    {
      "name": "دانشگاه‌ها",
      "intent": "به‌روزکردن آموزش و حفظ ثبت‌نام بدون افزایش شدید شهریه",
      "belief": "مهارت‌های موردنیاز سریع تغییر می‌کنند و تقاضا برای آموزش عملی رو به افزایش است.",
      "budget": 16,
      "risk": 4,
      "goals": [
        [
          5,
          140
        ],
        [
          2,
          130
        ]
      ],
      "options": [
        [
          "دوره‌های کوتاه عملی",
          4,
          2,
          [
            [
              5,
              "up",
              "medium"
            ],
            [
              2,
              "down",
              "small"
            ]
          ]
        ],
        [
          "همکاری با شرکت‌ها",
          3,
          3,
          [
            [
              5,
              "up",
              "small"
            ],
            [
              3,
              "up",
              "small"
            ]
          ]
        ]
      ]
    },
    {
      "name": "شرکت‌های نرم‌افزاری",
      "intent": "حفظ درآمد پایدار با نوآوری و کنترل هزینه‌های انتقال",
      "belief": "هزینه کمتر می‌تواند بازار را گسترش دهد، اما رقابت و تمرکز بازار نیز بالا می‌روند.",
      "budget": 16,
      "risk": 6,
      "goals": [
        [
          3,
          140
        ],
        [
          6,
          110
        ]
      ],
      "options": [
        [
          "گسترش محصولات",
          5,
          4,
          [
            [
              1,
              "up",
              "medium"
            ],
            [
              3,
              "up",
              "medium"
            ],
            [
              6,
              "up",
              "small"
            ]
          ]
        ],
        [
          "سرمایه‌گذاری در بازآموزی",
          4,
          2,
          [
            [
              2,
              "down",
              "small"
            ],
            [
              0,
              "up",
              "small"
            ],
            [
              3,
              "down",
              "small"
            ]
          ]
        ]
      ]
    },
    {
      "name": "کسب‌وکارهای کوچک",
      "intent": "دسترسی مقرون‌به‌صرفه به ابزارهای نرم‌افزاری و حفظ توان رقابت",
      "belief": "ابزارهای ارزان‌تر فرصت ایجاد می‌کنند، ولی وابستگی به عرضه‌کنندگان بزرگ ممکن است بیشتر شود.",
      "budget": 16,
      "risk": 4,
      "goals": [
        [
          4,
          170
        ],
        [
          6,
          110
        ]
      ],
      "options": [
        [
          "خرید ابزارهای آماده",
          3,
          3,
          [
            [
              4,
              "up",
              "medium"
            ],
            [
              1,
              "up",
              "small"
            ],
            [
              6,
              "up",
              "small"
            ]
          ]
        ],
        [
          "همکاری محلی برای ابزار مشترک",
          4,
          2,
          [
            [
              4,
              "up",
              "small"
            ],
            [
              6,
              "down",
              "small"
            ],
            [
              2,
              "up",
              "small"
            ]
          ]
        ]
      ]
    }
  ],
  "relations": [
    [
      0,
      1,
      0.2
    ],
    [
      0,
      2,
      -0.3
    ],
    [
      0,
      3,
      0.3
    ],
    [
      1,
      2,
      0.4
    ],
    [
      1,
      3,
      0.2
    ],
    [
      2,
      3,
      -0.2
    ]
  ]
};
