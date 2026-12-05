(() => {
  const form=document.querySelector('form:has(#import-json)');
  if(!form)return;
  const F=n=>form.elements.namedItem(n), V=n=>F(n)?.value.trim()||'', msg=t=>document.querySelector('#editor-message').textContent=t;
  const fields=['title','category_id','station_id','author','summary','body','cover','video','tags','source','rights','seo_title','seo_description'];
  const prompt=()=> '请基于我提供的真实素材，生成讲好中国故事网可直接导入的 JSON 对象。不得虚构数据、人名、机构合作或授权。字段：'+fields.join(', ')+'。category_id 可选：'+Array.from(F('category_id').options).map(o=>o.value+'='+o.textContent).join('；')+'。station_id 可选：'+Array.from(F('station_id').options).map(o=>o.value+'='+o.textContent).join('；')+'。正文用纯文本，标签逗号分隔，缺失来源/授权填写待核实，不要编造。只输出 JSON。';
  const render=()=>{
    const checks=[['标题',!!V('title')],['作者',!!V('author')],['摘要',!!V('summary')],['正文',!!V('body')],['来源',!!V('source')&&!/待核实|待确认/.test(V('source'))],['授权',!!V('rights')&&!/待核实|待确认/.test(V('rights'))],['标签',!!V('tags')],['SEO',!!V('seo_title')&&!!V('seo_description')]];
    document.querySelector('#quality').textContent='完整度 '+Math.round(checks.filter(c=>c[1]).length/checks.length*100)+'% · '+checks.map(c=>(c[1]?'✓ ':'○ ')+c[0]).join(' / ')+' · 正文 '+Array.from(V('body')).length+' 字符';
    const prev=document.querySelector('#article-preview');prev.replaceChildren();
    for(const [tag,content] of [['h2',V('title')||'文章标题'],['p',V('author')||'作者'],['strong',V('summary')||'摘要'],['p',V('body')||'正文']]){const el=document.createElement(tag);el.textContent=content;el.style.whiteSpace='pre-wrap';prev.append(el);}
  };
  const assign=(n,v)=>{if(F(n)&&typeof v==='string')F(n).value=v;};
  const update=()=>{render();msg('已更新编辑内容，请人工确认。');};
  document.querySelector('#import-content').onclick=()=>{try{const raw=document.querySelector('#import-json').value.trim().replace(/^\x60\x60\x60(?:json)?\s*/i,'').replace(/\s*\x60\x60\x60$/,'');const a=JSON.parse(raw);if(!a||typeof a!=='object'||Array.isArray(a))throw Error('必须为 JSON 对象');if(a.category_id!==undefined&&!Array.from(F('category_id').options).some(o=>o.value===String(a.category_id)))throw Error('栏目编号无效');if(a.station_id!==undefined&&!Array.from(F('station_id').options).some(o=>o.value===String(a.station_id)))throw Error('分站编号无效');for(const k of fields){if(k in a){if(k==='category_id'||k==='station_id') F(k).value=String(a[k]);else if(k==='tags'&&Array.isArray(a[k]))assign(k,a[k].join('，'));else assign(k,a[k]);}}F('imported').value='1';update();msg('内容已导入，尚未保存或发布。');}catch(e){msg('导入失败：'+e.message);}};
  const copy=async text=>{try{await navigator.clipboard.writeText(text);msg('已复制');}catch{document.querySelector('#import-json').value=text;msg('已填入文本框，可手动复制');}};
  document.querySelector('#copy-prompt').onclick=()=>copy(prompt());
  document.querySelector('#export-content').onclick=()=>copy(JSON.stringify(Object.fromEntries(fields.map(k=>[k,(k==='category_id'||k==='station_id')?Number(V(k)):V(k)])),null,2));
  document.querySelector('#summary-auto').onclick=()=>{assign('summary',Array.from(V('body').replace(/\s+/g,' ')).slice(0,120).join(''));update();};
  document.querySelector('#tags-auto').onclick=()=>{const corpus=V('title')+' '+V('summary')+' '+V('body');const terms=['全民健身','公益','中华文化','非遗','乡村振兴','国际交流','体育赛事','青少年','数字化','阅读','应急安全','志愿服务','文化传播','科技创新','纪录片','短视频','基金会'];assign('tags',terms.filter(t=>corpus.includes(t)).slice(0,6).join('，')||F('category_id').selectedOptions[0].textContent);update();};
  document.querySelector('#seo-auto').onclick=()=>{assign('seo_title',V('title'));assign('seo_description',Array.from(V('summary')||V('body')).slice(0,120).join(''));update();};
  document.querySelector('#format-body').onclick=()=>{assign('body',V('body').split(/\r?\n/).map(x=>x.trim()).filter(Boolean).join('\n\n'));update();};
  form.addEventListener('input',render);render();
})();

// NATIONAL_STATIONS_V1
