<?php require 'config.php'; head(SITE_NAME,'front');
$one=(int)($_GET['post']??0); $pg=(int)($_GET['page']??0); $cat=isset($_GET['cat'])?(int)$_GET['cat']:null; $all=isset($_GET['all']);
$pages=run('SELECT * FROM pages ORDER BY id')->fetchAll();
function img($f){ return $f && preg_match('/\.(jpg|png|gif|webp)$/',$f) ? '<img src="uploads/'.e($f).'" alt="">' : ''; }
?>
<header class="top"><a class="brand" href="index.php"><?= brand() ?></a>
<details><summary>&#9776; Menu</summary><nav><button type="button" class="close" aria-label="Close menu">&#10005;</button><?php $items=menu_items(); foreach(menu_keys() as $k) if(isset($items[$k])) echo '<a href="'.e($items[$k][1]).'">'.e($items[$k][0]).'</a>'; ?><div class="social"><?php foreach(['whatsapp'=>'WhatsApp','telegram'=>'Telegram','github'=>'GitHub','instagram'=>'Instagram'] as $k=>$n) if(setting("on_$k") && setting("url_$k")) echo '<a href="'.e(setting("url_$k")).'" target="_blank" rel="noopener noreferrer" aria-label="'.$n.'" title="'.$n.'"><img src="logo/'.$k.'.svg" alt="'.$n.'"></a>'; ?></div></nav></details></header>
<main>
<?php if($pg):
  foreach($pages as $p):
    if($p['id']==$pg): echo '<article class="post"><h2>'.e($p['title']).'</h2><p>'.rich($p['body']).'</p></article>'; endif;
  endforeach;
elseif($one):
  if($p=run('SELECT * FROM posts WHERE id=?',[$one])->fetch()):
    echo '<article class="post"><h2>'.e($p['title']).'</h2><small>'.e($p['created']).'</small><p>'.rich($p['body']).'</p>'; media($p); echo '</article>';
  endif;
elseif($all || $cat!==null):
  $title=$all?'All posts':($cat?run('SELECT name FROM menus WHERE id=?',[$cat])->fetchColumn():'Uncategorized');
  $rows=run('SELECT * FROM posts'.($all?'':($cat?' WHERE menu_id=?':' WHERE menu_id IS NULL')).' ORDER BY pos, id DESC',(!$all&&$cat)?[$cat]:[])->fetchAll();
  echo '<h2>'.e($title).'</h2>'; if(!$rows) echo '<p>No posts yet.</p>';
  foreach($rows as $p) echo '<article class="post">'.img($p['cover']).'<h3><a href="?post='.$p['id'].'">'.e($p['title']).'</a></h3><small>'.e($p['created']).'</small><p class="cut">'.e(plain($p['body'])).'</p><a class="more" href="?post='.$p['id'].'">Read more</a></article>';
else:
  if(setting('title')!=='') echo '<h1>'.e(setting('title')).'</h1>';
  if(setting('text')!=='') echo '<p>'.rich(setting('text')).'</p>';
  if(setting('slider','1')){
    $ids=array_filter(array_map('intval',explode(',',setting('picks'))));
    $rows=run('SELECT * FROM posts'.($ids?' WHERE id IN ('.implode(',',$ids).')':'').' ORDER BY pos, id DESC'.($ids?'':' LIMIT 8'))->fetchAll();
    echo '<div class="slider" id="slider">'; foreach($rows as $p) echo '<a class="slide" href="?post='.$p['id'].'">'.img($p['cover']?:$p['file']).'<span>'.e($p['title']).'</span></a>'; echo '</div>';
  }
  $hide=explode(',',setting('hide'));
  $titles=setting('ticker','1') ? array_values(array_filter(run('SELECT id,title FROM posts ORDER BY pos, id DESC')->fetchAll(), function($t) use($hide){ return !in_array($t['id'],$hide); })) : [];
  if($titles){
    $lines=[[],[]]; foreach($titles as $i=>$t) $lines[$i%2][]='<a href="?post='.$t['id'].'">'.e($t['title']).'</a>';
    if(setting('ticker_title','Latest posts')!=='') echo '<h2>'.e(setting('ticker_title','Latest posts')).'</h2>';
    echo '<div class="ticker">'; foreach($lines as $l) if($l) echo '<div class="line"><div class="track">'.implode('',$l).'</div></div>'; echo '</div>';
  }
  if(setting('cats','1')){
    echo '<h2>Categories</h2><div class="cats">';
    foreach(run('SELECT * FROM menus ORDER BY name') as $c) echo '<a href="?cat='.$c['id'].'">'.img($c['image']).'<span>'.e($c['name']).'</span></a>';
    if(run('SELECT 1 FROM posts WHERE menu_id IS NULL')->fetch()) echo '<a href="?cat=0"><span>Uncategorized</span></a>';
    echo '</div>';
  }
  [$type,$iid]=array_pad(explode(':',setting('info')),2,0);
  if(($type==='page'||$type==='post') && ($x=run('SELECT title,body FROM '.$type.'s WHERE id=?',[(int)$iid])->fetch()))
    echo '<article class="post info"><h2>'.e($x['title']).'</h2><p>'.rich($x['body']).'</p></article>';
endif ?>
<?php if(!$pg && !$one && !$all && $cat===null && setting('about_on')):
  $l=setting('about_layout','right'); $f=setting('about_img'); ?>
<section class="about <?= e($l) ?>"<?php if($l==='bg' && $f) echo ' style="background-image:linear-gradient(#0009,#0009),url(uploads/'.e($f).')"' ?>>
  <div><h2><?= e(setting('about_title')) ?></h2><p><?= rich(setting('about_text')) ?></p></div>
  <?php if($l!=='bg') echo img($f) ?>
</section>
<?php endif ?>
</main>
<script>
(function(){
  const d=document.querySelector('.top details'); let t;
  function set(on){
    clearTimeout(t);
    if(on){ d.open=true; d.offsetWidth; requestAnimationFrame(()=>d.classList.add('show')); }
    else { d.classList.remove('show'); t=setTimeout(()=>d.open=false,450); }
  }
  d.querySelector('summary').addEventListener('click',e=>{ e.preventDefault(); set(!d.classList.contains('show')); });
  d.querySelector('.close').addEventListener('click',()=>set(false));
  d.addEventListener('click',e=>{ if(e.target===d) set(false); });
  addEventListener('keydown',e=>{ if(e.key==='Escape') set(false); });
})();
</script>
<script>
(function(){
  const s=document.getElementById('slider'); if(!s || matchMedia('(prefers-reduced-motion: reduce)').matches) return; let hold=0;
  ['pointerdown','touchstart','wheel'].forEach(t=>s.addEventListener(t,()=>hold=Date.now(),{passive:true}));
  setInterval(()=>{
    if(Date.now()-hold<5000 || s.matches(':hover') || !s.firstElementChild) return;
    const end=s.scrollLeft+s.clientWidth>=s.scrollWidth-5;
    s.scrollTo({left:end?0:s.scrollLeft+s.firstElementChild.offsetWidth+16,behavior:'smooth'});
  },3000);
})();
</script>
<script>
if(!matchMedia('(prefers-reduced-motion: reduce)').matches) document.querySelectorAll('.line').forEach(line=>{
  const t=line.firstElementChild, w=t.scrollWidth;
  if(w<=line.clientWidth) return;
  [...t.children].forEach(a=>{ const c=a.cloneNode(true); c.tabIndex=-1; c.setAttribute('aria-hidden','true'); t.appendChild(c); });
  t.style.animationDuration=(w/40)+'s'; t.classList.add('run');
});
</script>
<?php foot(); ?>
