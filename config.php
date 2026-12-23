<?php
require __DIR__.'/site.php';
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS'])]);
session_start();
$db = new PDO('sqlite:'.__DIR__.'/data/site.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('CREATE TABLE IF NOT EXISTS users(id INTEGER PRIMARY KEY, name TEXT UNIQUE, pass TEXT);
CREATE TABLE IF NOT EXISTS posts(id INTEGER PRIMARY KEY, title TEXT, body TEXT, file TEXT, original TEXT, created TEXT)');
$db->exec('CREATE TABLE IF NOT EXISTS menus(id INTEGER PRIMARY KEY, name TEXT UNIQUE)');
foreach(["users ADD COLUMN role TEXT DEFAULT 'member'",'posts ADD COLUMN menu_id INTEGER','posts ADD COLUMN user_id INTEGER','menus ADD COLUMN image TEXT','posts ADD COLUMN pos INTEGER DEFAULT 0','posts ADD COLUMN cover TEXT'] as $c){
  try{ $db->exec("ALTER TABLE $c"); }catch(PDOException $x){}
}
$db->exec("UPDATE users SET role='admin' WHERE id=(SELECT MIN(id) FROM users) AND NOT EXISTS(SELECT 1 FROM users WHERE role='admin')");
$db->exec('CREATE TABLE IF NOT EXISTS pages(id INTEGER PRIMARY KEY, title TEXT, body TEXT); CREATE TABLE IF NOT EXISTS settings(k TEXT PRIMARY KEY, v TEXT)');
function run($sql,$v=[]){ global $db; $s=$db->prepare($sql); $s->execute($v); return $s; }
function setting($k,$d=''){ $v=run('SELECT v FROM settings WHERE k=?',[$k])->fetchColumn(); return $v===false?$d:$v; }
$_SESSION['csrf'] ??= bin2hex(random_bytes(16));
function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES); }
function token(){ return '<input type="hidden" name="csrf" value="'.$_SESSION['csrf'].'">'; }
if ($_SERVER['REQUEST_METHOD']==='POST' && !hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? ''))
  exit('Session expired or file too large. Go back and reload the page.');
function head($title,$class=''){ echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.e($title).'</title><link rel="icon" type="image/png" href="'.e(logo_src()).'"><link rel="stylesheet" href="style.css?v='.filemtime(__DIR__.'/style.css').'"></head><body class="'.$class.'">'; }
function foot(){ echo ''.footer_html().'<button type="button" id="up" aria-label="Back to top" onclick="window.scrollTo({top:0,behavior:\'smooth\'})">&#8593;</button><script>addEventListener("scroll",function(){document.getElementById("up").classList.toggle("show",scrollY>300)},{passive:true})</script><script src="fx.js?v='.filemtime(__DIR__.'/fx.js').'"></script>'; }
function links($s){
  return nl2br(preg_replace_callback('~\[([^\]\n]+)\]\((https?://[^\s)]+)\)|(https?://[^\s<>"]+[^\s<>".,;:!?)])~i', function($m){
    $u=!empty($m[3])?$m[3]:$m[2]; $t=!empty($m[3])?$m[3]:$m[1];
    return '<a class="text" href="'.$u.'" target="_blank" rel="noopener noreferrer">'.$t.'</a>';
  }, e($s)));
}
function rich($s){
  $out='';
  foreach(preg_split('~```[ \t]*\r?\n?(.*?)\r?\n?```~s',(string)$s,-1,PREG_SPLIT_DELIM_CAPTURE) as $i=>$part){
    if($i%2) $out.='<span class="codebox"><button type="button" class="copy">Copy</button><code>'.e(str_replace("\r",'',$part)).'</code></span>';
    else $out.=links(trim($part,"\r\n"));
  }
  return $out;
}
function plain($s){ $s=preg_replace('~```.*?```~s','',(string)$s); return preg_replace('~\[([^\]\n]+)\]\(https?://[^\s)]+\)~i','$1',$s); }
$db->exec('CREATE TABLE IF NOT EXISTS links(id INTEGER PRIMARY KEY, name TEXT, url TEXT)');
function menu_items(){
  $m=['home'=>['Home','index.php']];
  foreach(run('SELECT id,title FROM pages ORDER BY id') as $r) $m['page:'.$r['id']]=[$r['title'],'?page='.$r['id']];
  foreach(run('SELECT id,name FROM menus ORDER BY name') as $r) $m['cat:'.$r['id']]=[$r['name'],'?cat='.$r['id']];
  foreach(run('SELECT * FROM links ORDER BY id') as $r) $m['link:'.$r['id']]=[$r['name'],$r['url']];
  return $m+['all'=>['All posts','?all=1'],'login'=>['Login','login.php']];
}
function menu_keys(){ return array_filter(explode(',',setting('menu','home,all,login'))); }
function footer_html(){
  $s=setting('footer_style','normal');
  $w=$s==='wave'?'<svg class="sea-line" viewBox="0 0 2400 80" preserveAspectRatio="none" aria-hidden="true"><path d="M0 40Q300 0 600 40T1200 40T1800 40T2400 40V80H0Z"/></svg>':'';
  $c=$s==='wave'?setting('wave_color'):'';
  if($c) $w=str_replace('<path ','<path style="fill:'.e($c).'" ',$w);
  return '<footer class="'.e($s).'"'.($c?' style="background:'.e($c).'"':'').'>'.str_replace('class="sea-line"','class="sea-line"'.($c?' style="fill:'.e($c).'"':''),$w).'<div>'.nl2br(e(setting('footer_text',date('Y').' '.SITE_NAME))).'</div></footer>';
}
function logo_src(){ $f=setting('logo_img'); return $f?"uploads/$f":'images/logo.png'; }
function brand(){
  if(setting('logo_mode',(setting('logo_img')||is_file(__DIR__.'/images/logo.png'))?'image':'text')==='text') return '<span class="brand-text">'.e(setting('logo_text',SITE_NAME)).'</span>';
  return '<img src="'.e(logo_src()).'" alt="'.e(setting('logo_text',SITE_NAME)).'">';
}
function media($p){
  if(!$p['file']) return;
  $u='uploads/'.e($p['file']);
  if(preg_match('/\.(jpg|png|gif|webp)$/',$p['file'])) echo "<img src=\"$u\" alt=\"".e($p['title'])."\">";
  else echo "<p><a href=\"$u\" download=\"".e($p['original'])."\">Download ".e($p['original'])."</a></p>";
}
