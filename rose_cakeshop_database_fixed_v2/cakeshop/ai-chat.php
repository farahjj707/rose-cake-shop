<?php
require_once 'config.php';

function rose_json($data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function rose_has_col(mysqli $conn, string $table, string $column): bool {
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $column = $conn->real_escape_string($column);
    $res = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
    return $res && $res->num_rows > 0;
}
function rose_first_col(mysqli $conn, string $table, array $cols): string {
    foreach ($cols as $c) if (rose_has_col($conn, $table, $c)) return $c;
    return '';
}

if (isset($_GET['api']) && $_GET['api'] === 'items') {
    try {
        $nameCol   = rose_first_col($conn, 'items', ['name','title','item_name','product_name']);
        $descCol   = rose_first_col($conn, 'items', ['description','details','descr','item_description']);
        $priceCol  = rose_first_col($conn, 'items', ['price','item_price']);
        $imageCol  = rose_first_col($conn, 'items', ['image','img','photo','picture','filename']);
        $catCol    = rose_first_col($conn, 'items', ['category_id','cat_id']);
        $discCol   = rose_first_col($conn, 'items', ['discount_percent','discount','sale_percent']);
        $activeCol = rose_first_col($conn, 'items', ['is_active','active','status']);
        if (!$nameCol || !$priceCol || !$imageCol) {
            rose_json(['ok'=>false,'error'=>'Your items table must have name, price and image columns.'], 500);
        }
        $select  = "i.id, i.`$nameCol` AS name, ";
        $select .= $descCol ? "i.`$descCol` AS description, " : "'' AS description, ";
        $select .= "i.`$priceCol` AS price, i.`$imageCol` AS image, ";
        $select .= $catCol ? "i.`$catCol` AS category_id, " : "0 AS category_id, ";
        $select .= $discCol ? "COALESCE(i.`$discCol`,0) AS discount_percent, " : "0 AS discount_percent, ";
        $select .= "COALESCE(c.name,'') AS category_name, COALESCE(c.slug,'') AS category_slug";
        $join = $catCol ? " LEFT JOIN categories c ON c.id = i.`$catCol` " : " LEFT JOIN categories c ON 1=0 ";
        $where = "1=1";
        if ($activeCol) $where .= " AND (i.`$activeCol`=1 OR i.`$activeCol`='1' OR i.`$activeCol`='active' OR i.`$activeCol`='Active')";
        $sql = "SELECT $select FROM items i $join WHERE $where ORDER BY category_name ASC, name ASC";
        $res = $conn->query($sql);
        $items = [];
        while ($row = $res->fetch_assoc()) {
            $price = (float)$row['price'];
            $discount = (float)$row['discount_percent'];
            $final = round(max(0, $price - ($price * $discount / 100)), 2);
            $img = trim((string)$row['image']);
            if ($img && !preg_match('~^(https?:)?//|^data:|^/|^uploads/|^imeges/|^images/~i', $img)) $img = 'uploads/' . $img;
            $slug = (string)$row['category_slug'];
            $shopUrl = $slug ? ('category.php?type=' . rawurlencode($slug)) : 'categories.php';
            $items[] = [
                'id'=>(int)$row['id'],
                'name'=>(string)$row['name'],
                'description'=>(string)$row['description'],
                'price'=>$price,
                'discount_percent'=>$discount,
                'final_price'=>$final,
                'image'=>$img,
                'category_id'=>(int)$row['category_id'],
                'category_name'=>(string)$row['category_name'],
                'category_slug'=>$slug,
                'shop_url'=>$shopUrl
            ];
        }
        rose_json(['ok'=>true,'items'=>$items]);
    } catch (Throwable $e) {
        rose_json(['ok'=>false,'error'=>$e->getMessage()], 500);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Rosé AI Cake Match</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
:root{--rose:#e91e63;--rose2:#ff78a8;--pink:#fff0f6;--ink:#2c1d25;--muted:#806674;--line:#f3c2d5;--ok:#0d8f58;--gold:#b47600;--card:#fff}*{box-sizing:border-box}body{margin:0;font-family:Poppins,sans-serif;color:var(--ink);min-height:100vh;background:radial-gradient(circle at top,#ffe3ef 0,#fff9fc 42%,#fff 100%)}nav{height:74px;padding:0 7%;display:flex;align-items:center;justify-content:space-between;background:rgba(255,255,255,.88);backdrop-filter:blur(14px);box-shadow:0 10px 32px rgba(233,30,99,.10);position:sticky;top:0;z-index:10}.logo{font-size:34px;font-weight:800;color:var(--rose);text-decoration:none}.back{font-weight:800;color:var(--rose);text-decoration:none}.page{width:min(1040px,94%);margin:26px auto 45px}.advisor{background:rgba(255,255,255,.94);border:1px solid rgba(233,30,99,.16);border-radius:32px;box-shadow:0 22px 70px rgba(233,30,99,.14);overflow:hidden}.head{padding:20px 24px;background:linear-gradient(135deg,#fff,#fff0f6);border-bottom:1px solid var(--line);display:flex;gap:14px;align-items:center;justify-content:space-between}.brand{display:flex;align-items:center;gap:13px}.avatar{width:54px;height:54px;border-radius:19px;background:linear-gradient(135deg,var(--rose),var(--rose2));color:white;display:flex;align-items:center;justify-content:center;font-size:24px;box-shadow:0 10px 24px rgba(233,30,99,.25)}h1,h2,h3,h4,p{margin-top:0}.brand h1{font-size:22px;margin:0}.brand small{color:var(--muted)}.restart{border:0;background:#fff;border:1px solid #f2bad0;color:var(--rose);border-radius:999px;padding:10px 15px;font-weight:800;cursor:pointer}.chat{height:520px;overflow:auto;padding:24px;display:flex;flex-direction:column;gap:13px;background:linear-gradient(180deg,#fff,#fffafd)}.msg{max-width:82%;padding:14px 16px;border-radius:22px;font-size:14px;line-height:1.65;white-space:pre-line}.bot{align-self:flex-start;background:#fff;border:1px solid #f2cada;border-bottom-left-radius:7px;box-shadow:0 9px 24px rgba(0,0,0,.045)}.user{align-self:flex-end;background:linear-gradient(135deg,var(--rose),#ff6f9f);color:white;border-bottom-right-radius:7px}.chips{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}.chip{border:1px solid #f0b6cd;background:white;color:var(--rose);font-weight:800;border-radius:999px;padding:8px 13px;cursor:pointer;font-size:13px}.chip:hover{background:var(--pink)}.composer{border-top:1px solid var(--line);padding:15px;background:#fff;display:grid;grid-template-columns:auto 1fr auto;gap:10px}.upload,.send{height:48px;border:0;cursor:pointer}.upload{width:52px;border-radius:17px;background:var(--pink);color:var(--rose);font-size:20px}.send{border-radius:17px;background:var(--rose);color:white;font-weight:800;padding:0 22px}.composer input[type=text]{height:48px;border:1px solid #efbfd1;border-radius:17px;padding:0 15px;font:inherit;outline:none}.output{padding:20px 24px 25px;background:white;border-top:1px solid var(--line)}.outputHead{display:flex;align-items:center;justify-content:space-between;gap:10px}.outputHead h2{font-size:20px;margin:0}.mode{background:#fff4d9;color:#8d5d00;font-size:12px;font-weight:800;border-radius:999px;padding:7px 11px}.cards{display:grid;grid-template-columns:repeat(3,1fr);gap:15px;margin-top:16px}.card{background:var(--card);border:1px solid #f1c4d5;border-radius:24px;overflow:hidden;box-shadow:0 11px 28px rgba(233,30,99,.08);display:flex;flex-direction:column}.photoBox{position:relative;height:160px;background:var(--pink);overflow:hidden}.photoBox img{width:100%;height:100%;object-fit:cover;display:block}.rank{position:absolute;top:10px;left:10px;background:rgba(255,255,255,.94);color:var(--rose);font-weight:900;border-radius:999px;padding:6px 10px;font-size:12px}.same{position:absolute;top:10px;right:10px;background:#e9fff5;color:var(--ok);font-weight:900;border-radius:999px;padding:6px 10px;font-size:11px}.cardBody{padding:13px;display:flex;flex-direction:column;gap:7px;flex:1}.card h3{font-size:15px;margin:0}.desc{font-size:12px;color:var(--muted);line-height:1.5;min-height:36px;margin:0}.price{font-weight:900;color:var(--rose)}.why{font-size:11px;color:var(--ok);font-weight:800;line-height:1.45}.metrics{display:flex;flex-wrap:wrap;gap:5px}.metric{font-size:10px;border:1px solid #f0c4d5;background:#fff8fb;color:#76505f;border-radius:999px;padding:4px 7px}.openShop{margin-top:auto;display:inline-flex;justify-content:center;align-items:center;gap:7px;text-decoration:none;border-radius:14px;background:var(--rose);color:white;font-weight:900;padding:10px 11px;font-size:12px}.palette{display:flex;gap:6px;flex-wrap:wrap}.sw{width:22px;height:22px;border-radius:50%;border:2px solid white;box-shadow:0 3px 10px rgba(0,0,0,.18)}.typing{display:inline-flex;gap:4px}.typing i{width:7px;height:7px;border-radius:50%;background:#e38aaa;animation:t 1s infinite}.typing i:nth-child(2){animation-delay:.15s}.typing i:nth-child(3){animation-delay:.3s}@keyframes t{50%{transform:translateY(-4px);opacity:.8}}.empty{color:var(--muted);padding:16px;border:1px dashed #edbad0;border-radius:18px;background:#fff9fc}.progress{font-size:12px;color:var(--muted);font-weight:700}.hidden{display:none}@media(max-width:850px){.cards{grid-template-columns:1fr 1fr}.chat{height:480px}.msg{max-width:94%}}@media(max-width:600px){nav{padding:0 5%}.logo{font-size:29px}.back{font-size:13px}.head{align-items:flex-start;flex-direction:column}.cards{grid-template-columns:1fr}.composer{grid-template-columns:auto 1fr}.send{grid-column:2}.chat{padding:16px;height:455px}}
</style>
</head>
<body>
<nav><a class="logo" href="welcome.php">Rosé</a><a class="back" href="categories.php"><i class="fa-solid fa-store"></i> Back to shop</a></nav>
<main class="page">
<section class="advisor">
  <div class="head">
    <div class="brand"><div class="avatar"><i class="fa-solid fa-camera-retro"></i></div><div><h1>AI Cake Matcher</h1><small id="status">Loading shop cakes...</small></div></div>
    <button class="restart" onclick="restartChat()"><i class="fa-solid fa-rotate-right"></i> Restart</button>
  </div>
  <div class="chat" id="chat"></div>
  <div class="composer">
    <button class="upload" title="Upload reference cake photo" onclick="document.getElementById('photoInput').click()"><i class="fa-solid fa-image"></i></button>
    <input id="photoInput" class="hidden" type="file" accept="image/png,image/jpeg,image/webp">
    <input id="textInput" type="text" placeholder="Example: pink girl cake, white wedding, chocolate birthday...">
    <button class="send" onclick="sendText()">Send</button>
  </div>
  <div class="output">
    <div class="outputHead"><h2>Best matches</h2><span class="mode" id="mode">Preparing images</span></div>
    <div id="cards" class="cards"><div class="empty">I am analyzing your shop cake photos first...</div></div>
  </div>
</section>
</main>
<script>
const $=id=>document.getElementById(id), chat=$('chat'), cards=$('cards'), input=$('textInput'), photoInput=$('photoInput');
let shopItems=[], shopFeatures=[], ready=false, profile={text:'',colors:[],type:'',photo:null};
const TYPES={girl:['girl','girls','princess','barbie','pink birthday','female','daughter'],boy:['boy','boys','blue birthday','son','cars','spiderman','football'],wedding:['wedding','bride','groom','engagement','anniversary','white elegant','luxury'],birthday:['birthday','happy birthday','party'],graduation:['graduation','graduate','congrats'],chocolate:['chocolate','cocoa','brown'],flower:['flower','rose','floral','flowers'],kids:['kids','children','child','baby']};
const COLOR_DB=[['pink',[235,75,138],['pink','rose','rosy','fuchsia']],['white',[245,242,235],['white','ivory','cream']],['red',[210,35,55],['red','cherry']],['blue',[50,115,210],['blue','navy','sky']],['brown',[112,70,40],['brown','chocolate','cocoa']],['black',[25,25,28],['black','dark']],['gold',[218,165,45],['gold','golden']],['purple',[150,80,190],['purple','violet','lavender']],['yellow',[245,210,70],['yellow','lemon']],['green',[70,150,90],['green','mint']],['orange',[240,135,55],['orange']],['gray',[150,150,150],['gray','silver']]];
function esc(s){return String(s??'').replace(/[&<>'"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[c]));}
function addMsg(who,html,chips=[]){const d=document.createElement('div');d.className='msg '+who;d.innerHTML=html+(chips.length?`<div class="chips">${chips.map(c=>`<button class="chip" onclick="quick('${esc(c.value)}')">${esc(c.label)}</button>`).join('')}</div>`:'');chat.appendChild(d);chat.scrollTop=chat.scrollHeight;return d;}
function typing(){return addMsg('bot','<span class="typing"><i></i><i></i><i></i></span>');}
function replaceMsg(el,html,chips=[]){el.innerHTML=html+(chips.length?`<div class="chips">${chips.map(c=>`<button class="chip" onclick="quick('${esc(c.value)}')">${esc(c.label)}</button>`).join('')}</div>`:'');chat.scrollTop=chat.scrollHeight;}
function quick(v){input.value=v;sendText();}
function restartChat(){profile={text:'',colors:[],type:'',photo:null};chat.innerHTML='';addMsg('bot',`Hi 💗 I can find the same or closest cake from our shop photos.<br><br>Tell me the cake type/color, or upload a reference photo.`,[{label:'Pink girl cake',value:'pink girl birthday cake'},{label:'White wedding cake',value:'white wedding elegant cake'},{label:'Chocolate birthday',value:'chocolate birthday cake'},{label:'Upload photo',value:'upload photo'}]);renderResults(rank().slice(0,6),'Ready');}
async function loadItems(){try{const r=await fetch('ai-chat.php?api=items',{cache:'no-store'});const j=await r.json();if(!j.ok)throw new Error(j.error||'Cannot load items');shopItems=j.items||[];$('status').textContent=`Analyzing ${shopItems.length} cake photos...`;await analyzeAllShopImages();ready=true;$('status').textContent=`Ready: ${shopFeatures.filter(x=>x.fx).length}/${shopItems.length} photos analyzed`;restartChat();}catch(e){$('status').textContent='Database/image loading error';cards.innerHTML=`<div class="empty">${esc(e.message)}</div>`;addMsg('bot','Error: '+esc(e.message));}}
async function analyzeAllShopImages(){shopFeatures=[];let done=0;for(const item of shopItems){let fx=null;try{fx=await analyzeImageUrl(item.image);}catch(e){fx=null;}shopFeatures.push({...item,fx});done++;$('mode').textContent=`Analyzed ${done}/${shopItems.length}`;}}
function parseText(text){profile.text=(profile.text+' '+text).trim();let low=text.toLowerCase();for(const [type,words] of Object.entries(TYPES)){if(words.some(w=>low.includes(w)))profile.type=type;}for(const [name,rgb,words] of COLOR_DB){if(words.some(w=>low.includes(w))&&!profile.colors.includes(name))profile.colors.push(name);}}
function sendText(){let text=input.value.trim();if(!text)return;input.value='';addMsg('user',esc(text));parseText(text);const low=text.toLowerCase();let t=typing();setTimeout(()=>{if(low.includes('upload')||low.includes('photo')||low.includes('image')){replaceMsg(t,'Press the image button 📷 and upload a cake photo. I will compare shape, colors, texture, and visual fingerprint with every shop cake.');return;}let list=rank().slice(0,6);renderResults(list,'Text + shop image matching');let top=list[0];replaceMsg(t, top?`I matched your request with the shop photos.<br><br>Best result: <b>${esc(top.name)}</b><br>Match: <b>${Math.round(top.score)}%</b><br>${esc(top.reason)}`:'I could not find items yet.',[{label:'Upload photo to be more accurate',value:'upload photo'},{label:'Show pink cakes',value:'pink cake'},{label:'Show wedding cakes',value:'wedding white cake'}]);},250);}
photoInput.addEventListener('change',async e=>{const f=e.target.files[0];if(!f)return;addMsg('user','📷 Uploaded reference photo: '+esc(f.name));const t=typing();try{const fx=await analyzeFile(f);profile.photo=fx;fx.colorNames.forEach(c=>{if(!profile.colors.includes(c))profile.colors.push(c);});if(!profile.type) profile.type=guessTypeFromFeatures(fx);const list=rank().slice(0,6);renderResults(list,'Photo comparison: color + shape + texture');const top=list[0];let exact=top && (top.exact || top.score>=94);replaceMsg(t,`I processed your photo and compared it with <b>${shopFeatures.length}</b> shop cakes.<br><br>Detected type: <b>${esc(fx.style)}</b><br>Dominant colors: <b>${esc(fx.colorNames.join(', '))}</b><br>Shape/detail: <b>${Math.round(fx.edgeDensity*100)}%</b> edge detail<br><br>${exact?'✅ This looks like the same / very close shop cake.':'✨ This is the closest cake in the shop.'}<br><b>${esc(top?.name||'No result')}</b> — <b>${Math.round(top?.score||0)}%</b>`,[{label:'More pink similar cakes',value:'pink cake'},{label:'Wedding similar cakes',value:'white wedding cake'}]);}catch(err){replaceMsg(t,'I could not process this image. Please upload JPG, PNG, or WEBP.');}e.target.value='';});
function renderResults(list,mode){$('mode').textContent=mode;cards.innerHTML=list.length?list.map((p,i)=>`<div class="card"><div class="photoBox"><img src="${esc(p.image)}" onerror="this.style.display='none'"><span class="rank">#${i+1} · ${Math.round(p.score||0)}%</span>${p.exact?'<span class="same">same image</span>':''}</div><div class="cardBody"><h3>${esc(p.name)}</h3><p class="desc">${esc((p.description||p.category_name||'').slice(0,90))}</p><div class="price">${Number(p.final_price||p.price||0).toFixed(2)} ILS</div><div class="palette">${(p.fx?.dominant||[]).slice(0,5).map(c=>`<span class="sw" title="${esc(c.name)}" style="background:rgb(${c.rgb.join(',')})"></span>`).join('')}</div><div class="why">${esc(p.reason||'closest visual match')}</div><div class="metrics"><span class="metric">color ${Math.round(p.parts?.color||0)}%</span><span class="metric">shape ${Math.round(p.parts?.shape||0)}%</span><span class="metric">type ${Math.round(p.parts?.type||0)}%</span></div><a class="openShop" href="${esc(p.shop_url||'categories.php')}"><i class="fa-solid fa-store"></i> Open in shop</a></div></div>`).join(''):'<div class="empty">No matching cakes found.</div>';}
function rank(){return shopFeatures.map(item=>{let score=0,reason=[],parts={color:0,shape:0,type:0,text:0};const fx=item.fx;const text=(item.name+' '+item.description+' '+item.category_name+' '+item.category_slug).toLowerCase();if(profile.type){let typeHit=(text.includes(profile.type)||TYPES[profile.type]?.some(w=>text.includes(w))||fx?.style.includes(profile.type));parts.type=typeHit?100:20;score+=typeHit?16:3;if(typeHit)reason.push('same cake type');}if(profile.colors.length){let imgColor=fx?colorNameScore(profile.colors,fx.colorNames):0;let textColor=profile.colors.some(c=>text.includes(c))?1:0;parts.color=Math.max(imgColor*100,textColor?80:0);score+=imgColor*20+(textColor?8:0);if(imgColor>.45||textColor)reason.push('matching colors');}
if(profile.text){const words=profile.text.toLowerCase().split(/[^a-z0-9]+/).filter(w=>w.length>2&&!['cake','want','need','show','with','for'].includes(w));const hits=words.filter(w=>text.includes(w)).length;parts.text=Math.min(100,hits*22);score+=Math.min(14,hits*4);}
let exact=false;if(profile.photo&&fx){const comp=compareFeatures(profile.photo,fx);parts.color=comp.color*100;parts.shape=comp.shape*100;score+=comp.color*30+comp.hash*28+comp.shape*18+comp.texture*12+comp.style*8;exact=(comp.hash>.91&&comp.color>.72)||(comp.hash>.86&&comp.shape>.75&&comp.color>.62);if(exact){score+=20;reason.push('same visual fingerprint');}else{if(comp.color>.55)reason.push('similar colors'); if(comp.shape>.55)reason.push('similar shape'); if(comp.texture>.55)reason.push('similar decoration details');}}
if(!profile.text&&!profile.photo)score+=Math.min(8,(item.id*7)%9);score=Math.max(0,Math.min(100,score));return{...item,score,exact,parts,reason:[...new Set(reason)].slice(0,4).join(', ')||'closest cake in shop'};}).sort((a,b)=>b.score-a.score || (b.exact?1:0)-(a.exact?1:0));}
function colorNameScore(a,b){if(!a?.length||!b?.length)return 0;let hit=0;for(const c of a)if(b.includes(c))hit++;return hit/Math.max(a.length,1);}function compareFeatures(a,b){const color=0.55*histIntersection(a.hsvHist,b.hsvHist)+0.25*histIntersection(a.rgbHist,b.rgbHist)+0.20*colorNameScore(a.colorNames,b.colorNames);const hash=0.45*(1-hamming(a.dhash,b.dhash)/256)+0.35*(1-hamming(a.ahash,b.ahash)/256)+0.20*(1-hamming(a.blockHash,b.blockHash)/64);const shape=0.45*cosine(a.edgeGrid,b.edgeGrid)+0.25*cosine(a.radial,b.radial)+0.20*(1-Math.min(1,Math.abs(a.aspect-b.aspect)/1.4))+0.10*(1-Math.min(1,Math.abs(a.edgeDensity-b.edgeDensity)/.35));const texture=1-Math.min(1,Math.abs(a.edgeDensity-b.edgeDensity)/.30);const style=(a.style===b.style)?1:(a.colorNames.some(c=>b.colorNames.includes(c))?.45:.2);return{color,hash,shape,texture,style};}
function analyzeImageUrl(src){return new Promise((res,rej)=>{const im=new Image();im.crossOrigin='anonymous';im.onload=()=>res(analyzeImage(im));im.onerror=()=>rej(new Error('load image failed'));im.src=src+(src.includes('?')?'&':'?')+'ai='+(Date.now()%100000);});}
function analyzeFile(file){return new Promise((res,rej)=>{const im=new Image();im.onload=()=>res(analyzeImage(im));im.onerror=rej;im.src=URL.createObjectURL(file);});}
function analyzeImage(img){const W=144,H=144,c=document.createElement('canvas'),x=c.getContext('2d',{willReadFrequently:true});c.width=W;c.height=H;x.fillStyle='#fff';x.fillRect(0,0,W,H);const s=Math.min(img.width,img.height),sx=(img.width-s)/2,sy=(img.height-s)/2;x.drawImage(img,sx,sy,s,s,0,0,W,H);const data=x.getImageData(0,0,W,H).data;const rgbHist=new Array(512).fill(0),hsvHist=new Array(12*4*4).fill(0),bucket={},edgeGrid=new Array(16).fill(0),radial=new Array(8).fill(0);let total=0,edgeTotal=0,bright=0,satSum=0;for(let y=0;y<H;y++){for(let xx=0;xx<W;xx++){const i=(y*W+xx)*4,r=data[i],g=data[i+1],b=data[i+2],a=data[i+3];if(a<40)continue;const mx=Math.max(r,g,b),mn=Math.min(r,g,b);const isBg=(mx>246&&mn>238&&(xx<10||y<10||xx>W-11||y>H-11));if(isBg)continue;total++;bright+=(r+g+b)/3;const hsv=rgb2hsv(r,g,b);satSum+=hsv.s;rgbHist[(r>>5)*64+(g>>5)*8+(b>>5)]++;const hi=Math.min(11,Math.floor(hsv.h/30)),si=Math.min(3,Math.floor(hsv.s*4)),vi=Math.min(3,Math.floor(hsv.v*4));hsvHist[hi*16+si*4+vi]++;const q=[Math.round(r/22)*22,Math.round(g/22)*22,Math.round(b/22)*22].join(',');bucket[q]=(bucket[q]||0)+1;}}
for(let y=1;y<H-1;y++){for(let xx=1;xx<W-1;xx++){const l=gray(data,(y*W+xx-1)*4),r=gray(data,(y*W+xx+1)*4),u=gray(data,((y-1)*W+xx)*4),d=gray(data,((y+1)*W+xx)*4);const e=Math.abs(l-r)+Math.abs(u-d);if(e>58){edgeTotal++;const gx=Math.min(3,Math.floor(xx/(W/4))),gy=Math.min(3,Math.floor(y/(H/4)));edgeGrid[gy*4+gx]++;const dx=xx-W/2,dy=y-H/2,ri=Math.min(7,Math.floor(Math.sqrt(dx*dx+dy*dy)/(W/2)*8));radial[ri]++;}}}
normalizeInPlace(rgbHist);normalizeInPlace(hsvHist);normalizeInPlace(edgeGrid);normalizeInPlace(radial);bright/=Math.max(1,total);satSum/=Math.max(1,total);const dominant=Object.entries(bucket).sort((a,b)=>b[1]-a[1]).slice(0,8).map(([k,v])=>{const rgb=k.split(',').map(Number);return{rgb,name:nearestColor(rgb),weight:v/Math.max(1,total)}});const colorNames=[...new Set(dominant.map(d=>d.name))].slice(0,5);const dhash=makeDHash(img,16),ahash=makeAHash(img,16),blockHash=makeBlockHash(img,8);const edgeDensity=edgeTotal/((W-2)*(H-2));const style=guessStyle(colorNames,bright,satSum,edgeDensity);return{rgbHist,hsvHist,dominant,colorNames,dhash,ahash,blockHash,edgeGrid,radial,bright,saturation:satSum,edgeDensity,aspect:img.width/img.height,style};}
function rgb2hsv(r,g,b){r/=255;g/=255;b/=255;const mx=Math.max(r,g,b),mn=Math.min(r,g,b),d=mx-mn;let h=0;if(d){if(mx===r)h=60*(((g-b)/d)%6);else if(mx===g)h=60*((b-r)/d+2);else h=60*((r-g)/d+4);}if(h<0)h+=360;return{h,s:mx?d/mx:0,v:mx};}function nearestColor(rgb){let best='pink',bd=1e9;for(const [name,crgb] of COLOR_DB){const d=(rgb[0]-crgb[0])**2+(rgb[1]-crgb[1])**2+(rgb[2]-crgb[2])**2;if(d<bd){bd=d;best=name;}}return best;}function guessStyle(names,bright,sat,edge){if(names.includes('white')&&bright>165)return'wedding';if(names.includes('pink'))return'girl';if(names.includes('blue'))return'boy';if(names.includes('brown')||names.includes('black'))return'chocolate';if(edge>.20)return'flower';return'birthday';}function guessTypeFromFeatures(fx){return fx.style||'';}function gray(d,i){return(d[i]+d[i+1]+d[i+2])/3;}function normalizeInPlace(a){const s=a.reduce((x,y)=>x+y,0)||1;for(let i=0;i<a.length;i++)a[i]/=s;}function histIntersection(a,b){let s=0;for(let i=0;i<Math.min(a.length,b.length);i++)s+=Math.min(a[i],b[i]);return s;}function cosine(a,b){let dot=0,aa=0,bb=0;for(let i=0;i<Math.min(a.length,b.length);i++){dot+=a[i]*b[i];aa+=a[i]*a[i];bb+=b[i]*b[i];}return dot/(Math.sqrt(aa)*Math.sqrt(bb)||1);}function hamming(a,b){if(!a||!b||a.length!==b.length)return 999;let n=0;for(let i=0;i<a.length;i++)if(a[i]!==b[i])n++;return n;}function smallCanvas(img,w,h){const c=document.createElement('canvas'),x=c.getContext('2d',{willReadFrequently:true});c.width=w;c.height=h;x.drawImage(img,0,0,w,h);return x.getImageData(0,0,w,h).data;}function makeDHash(img,n){const d=smallCanvas(img,n+1,n);let s='';for(let y=0;y<n;y++)for(let x=0;x<n;x++)s+=gray(d,(y*(n+1)+x)*4)>gray(d,(y*(n+1)+x+1)*4)?'1':'0';return s;}function makeAHash(img,n){const d=smallCanvas(img,n,n),arr=[];for(let i=0;i<d.length;i+=4)arr.push(gray(d,i));const avg=arr.reduce((a,b)=>a+b,0)/arr.length;return arr.map(v=>v>avg?'1':'0').join('');}function makeBlockHash(img,n){const d=smallCanvas(img,n,n),arr=[];for(let i=0;i<d.length;i+=4)arr.push(gray(d,i));const avg=arr.reduce((a,b)=>a+b,0)/arr.length;return arr.map(v=>v>avg?'1':'0').join('');}
input.addEventListener('keydown',e=>{if(e.key==='Enter')sendText();});
loadItems();
</script>
</body>
</html>