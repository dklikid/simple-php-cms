<?php require 'config.php';
$me=run('SELECT * FROM users WHERE id=?',[$_SESSION['uid']??0])->fetch();
if(!$me){ header('Location: login.php'); exit; }
$admin=$me['role']==='admin'; $msg='';
$tab=$admin?($_GET['tab']??'posts'):'posts';
function upload($field,$images=false){ global $msg;
  $up=$_FILES[$field]??null; if(!$up || $up['error']===UPLOAD_ERR_NO_FILE) return null;
  $t=['image/jpeg'=>'jpg','image/png'=>'png','image/gif'=>'gif','image/webp'=>'webp'];
  if(!$images) $t+=['application/pdf'=>'pdf','application/zip'=>'zip','application/vnd.openxmlformats-officedocument.wordprocessingml.document'=>'docx','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'=>'xlsx'];
  $ext=($up['error']===UPLOAD_ERR_OK && $up['size']<=10*1024*1024)?($t[(new finfo(FILEINFO_MIME_TYPE))->file($up['tmp_name'])]??null):null;
  $name=bin2hex(random_bytes(12)).".$ext";
  if(!$ext || !move_uploaded_file($up['tmp_name'],__DIR__."/uploads/$name")){ $msg='Upload failed. Check the file type and size (max 10 MB).'; return null; }
  return [$name,basename($up['name'])];
}
function drop($f){ if($f) @unlink(__DIR__."/uploads/$f"); }
function place($id,$to){
  $ids=run('SELECT id FROM posts WHERE id<>? ORDER BY pos, id DESC',[$id])->fetchAll(PDO::FETCH_COLUMN);
  array_splice($ids,max(0,$to-1),0,[$id]);
  foreach($ids as $i=>$x) run('UPDATE posts SET pos=? WHERE id=?',[$i+1,$x]);
}
function mine($id){ global $admin,$me; $p=run('SELECT * FROM posts WHERE id=?',[$id])->fetch(); return ($p && ($admin||$p['user_id']==$me['id']))?$p:null; }
if($_SERVER['REQUEST_METHOD']==='POST'){
  $do=$_POST['do']??''; $id=(int)($_POST['id']??0); $name=trim($_POST['name']??''); $body=trim($_POST['body']??'');
  if($do==='logout'){ session_destroy(); header('Location: login.php'); exit; }
  if($do==='post' && $name!==''){
    $old=$id?mine($id):null; if($id && !$old) exit('Not allowed');
    $new=upload('file'); $cv=upload('cover',true);
    if($msg){ drop($new[0]??null); drop($cv[0]??null); }
    else {
      $file=$old['file']??null; $orig=$old['original']??null;
      if($new || isset($_POST['nofile'])){ drop($file); [$file,$orig]=$new??[null,null]; }
      $cat=((int)($_POST['cat']??0))?:null;
      if($old) run('UPDATE posts SET title=?,body=?,file=?,original=?,menu_id=? WHERE id=?',[$name,$body,$file,$orig,$cat,$id]);
      else { run('INSERT INTO posts(title,body,file,original,created,menu_id,user_id) VALUES(?,?,?,?,?,?,?)',[$name,$body,$file,$orig,date('d/m/Y H:i'),$cat,$me['id']]); place((int)$db->lastInsertId(),1); }
      $pid=$old?$id:(int)run('SELECT id FROM posts WHERE pos=1')->fetchColumn();
      if($cv || isset($_POST['nocover'])){ drop($old['cover']??null); run('UPDATE posts SET cover=? WHERE id=?',[$cv[0]??null,$pid]); }
      $msg='Post saved.';
    }
  } elseif($do==='del_post' && ($p=mine($id))){ drop($p['file']); drop($p['cover']); run('DELETE FROM posts WHERE id=?',[$id]); $msg='Post deleted.'; }
  elseif($do==='password'){
    $new=$_POST['new']??'';
    if(!password_verify($_POST['old']??'',$me['pass'])) $msg='Current password is wrong.';
    elseif(strlen($new)<8) $msg='New password needs at least 8 characters.';
    else { run('UPDATE users SET pass=? WHERE id=?',[password_hash($new,PASSWORD_DEFAULT),$me['id']]); $msg='Password changed.'; }
  }
  elseif($admin){
    if($do==='move'){ place($id,(int)$_POST['to']); $msg='Position updated.'; }
    if($do==='page' && $name!==''){
      if($id) run('UPDATE pages SET title=?,body=? WHERE id=?',[$name,$body,$id]); else run('INSERT INTO pages(title,body) VALUES(?,?)',[$name,$body]);
      $msg='Page saved.';
    }
    if($do==='del_page'){ run('DELETE FROM pages WHERE id=?',[$id]); $msg='Page deleted.'; }
    if($do==='cat' && $name!==''){
      $img=upload('photo',true);
      if(!$msg){
        run('INSERT OR IGNORE INTO menus(name) VALUES(?)',[$name]);
        if($img){ drop(run('SELECT image FROM menus WHERE name=?',[$name])->fetchColumn()); run('UPDATE menus SET image=? WHERE name=?',[$img[0],$name]); }
        $msg='Category saved.';
      }
    }
    if($do==='del_cat'){ drop(run('SELECT image FROM menus WHERE id=?',[$id])->fetchColumn()); run('UPDATE posts SET menu_id=NULL WHERE menu_id=?',[$id]); run('DELETE FROM menus WHERE id=?',[$id]); $msg='Category deleted.'; }
    if($do==='member'){
      $pw=$_POST['password']??'';
      if($name==='' || strlen($pw)<8) $msg='Username and a password of at least 8 characters are required.';
      elseif(run('SELECT 1 FROM users WHERE name=?',[$name])->fetch()) $msg='Username already taken.';
      else { run("INSERT INTO users(name,pass,role) VALUES(?,?,'member')",[$name,password_hash($pw,PASSWORD_DEFAULT)]); $msg='Member added.'; }
    }
    if($do==='del_member'){ run("DELETE FROM users WHERE id=? AND role='member'",[$id]); $msg='Member deleted.'; }
    if($do==='add_link'){
      $to=$_POST['to']??''; $url=trim($_POST['url']??'');
      if(preg_match('/^(page|post|cat):(\d+)$/',$to,$m)) $url='?'.$m[1].'='.$m[2];
      elseif($url!=='' && !preg_match('~^(https?://|mailto:|tel:)~i',$url)) $url='https://'.$url;
      if($name==='' || $url==='') $msg='Enter a name, then choose a target or type a link.';
      else {
        run('INSERT INTO links(name,url) VALUES(?,?)',[$name,$url]);
        run("INSERT OR REPLACE INTO settings(k,v) VALUES('menu',?)",[implode(',',array_merge(menu_keys(),['link:'.$db->lastInsertId()]))]);
        $msg='Menu item added.';
      }
    }
    if($do==='del_link'){ run('DELETE FROM links WHERE id=?',[$id]); $msg='Menu item deleted.'; }
    if($do==='menu'){
      $on=$_POST['on']??[]; usort($on,function($a,$b){ return (int)($_POST['ord'][$a]??0) <=> (int)($_POST['ord'][$b]??0); });
      run("INSERT OR REPLACE INTO settings(k,v) VALUES('menu',?)",[$on?implode(',',$on):',']); $msg='Menu saved.';
    }
    if($do==='social'){
      foreach(['whatsapp','telegram','github','instagram'] as $k){
        $u=trim($_POST['url'][$k]??'');
        if($k==='whatsapp' && preg_match('/^[\d +()-]{8,}$/',$u)) $u='https://wa.me/'.preg_replace('/^0/','62',preg_replace('/\D/','',$u));
        elseif($u!=='' && !preg_match('~^https?://~i',$u)) $u='https://'.$u;
        run('INSERT OR REPLACE INTO settings(k,v) VALUES(?,?)',["url_$k",$u]);
        run('INSERT OR REPLACE INTO settings(k,v) VALUES(?,?)',["on_$k",isset($_POST['on'][$k])?'1':'0']);
      }
      $msg='Social links saved.';
    }
    if($do==='logo'){
      $img=upload('logo',true);
      if(!$msg){
        if($img || isset($_POST['reset'])){ drop(setting('logo_img')); run('INSERT OR REPLACE INTO settings(k,v) VALUES(?,?)',['logo_img',$img[0]??'']); }
        $v=['logo_mode'=>($_POST['mode']??'')==='text'?'text':'image','logo_text'=>$name!==''?$name:SITE_NAME];
        foreach($v as $k=>$x) run('INSERT OR REPLACE INTO settings(k,v) VALUES(?,?)',[$k,$x]);
        $msg='Logo saved.';
      }
    }
    if($do==='design'){
      $img=upload('photo',true);
      if(!$msg){
        if($img || isset($_POST['nophoto'])){ drop(setting('about_img')); run('INSERT OR REPLACE INTO settings(k,v) VALUES(?,?)',['about_img',$img[0]??'']); }
        $v=['footer_text'=>trim($_POST['footer_text']??''),'footer_style'=>in_array($_POST['footer_style']??'',['normal','wave','dark'])?$_POST['footer_style']:'normal',
          'about_on'=>isset($_POST['about_on'])?'1':'0','about_title'=>$name,'about_text'=>$body,'about_layout'=>in_array($_POST['layout']??'',['right','left','bg'])?$_POST['layout']:'right'];
        $c=ltrim(trim($_POST['wave_color']??''),'#');
        $v['wave_color']=preg_match('/^([0-9a-f]{3}|[0-9a-f]{6})$/i',$c)?"#$c":'';
        foreach($v as $k=>$x) run('INSERT OR REPLACE INTO settings(k,v) VALUES(?,?)',[$k,$x]);
        $msg=($c!=='' && !$v['wave_color'])?'Saved, but the colour code is not valid, so the default is used.':'Footer and About saved.';
      }
    }
    if($do==='home'){
      $v=['title'=>$name,'text'=>$body,'slider'=>isset($_POST['slider'])?'1':'0','cats'=>isset($_POST['cats'])?'1':'0','info'=>$_POST['info']??'','ticker'=>isset($_POST['ticker'])?'1':'0','ticker_title'=>trim($_POST['ticker_title']??''),
        'hide'=>implode(',',array_diff(array_map('intval',$_POST['all']??[]),array_map('intval',$_POST['show']??[]))),'picks'=>implode(',',array_map('intval',$_POST['picks']??[]))];
      foreach($v as $k=>$x) run('INSERT OR REPLACE INTO settings(k,v) VALUES(?,?)',[$k,$x]);
      $msg='Home page saved.';
    }
  }
}
function start($do,$id=0){ echo '<input type="hidden" name="do" value="'.$do.'"><input type="hidden" name="id" value="'.(int)$id.'">'.token(); }
function del($do,$id){ echo '<form method="post" onsubmit="return confirm(\'Delete this item?\')">'; start($do,$id); echo '<button class="link">Delete</button></form>'; }
$cats=run('SELECT * FROM menus ORDER BY name')->fetchAll();
$edit=(int)($_GET['edit']??0);
head('Dashboard'); ?>
<header><strong>Dashboard</strong><a href="index.php">View website</a>
<form method="post"><?php start('logout') ?><button class="link">Log out</button></form></header>
<main>
<?php if($admin): ?><p class="tabs"><?php foreach(['posts'=>'Posts','pages'=>'Pages','cats'=>'Categories','home'=>'Home page','menu'=>'Menu','social'=>'Social','design'=>'Logo, Footer & About','members'=>'Members'] as $k=>$l) echo '<a class="'.($tab===$k?'on':'').'" href="?tab='.$k.'">'.$l.'</a>'; ?></p><?php endif ?>
<?php if($msg) echo '<p class="msg">'.e($msg).'</p>';
if($tab==='posts'):
  $p=$edit?mine($edit):null; ?>
<form class="box" method="post" action="?tab=posts" enctype="multipart/form-data">
  <h2><?= $p?'Edit post':'Write a post' ?></h2><?php start('post',$p['id']??0) ?>
  <input name="name" placeholder="Title" value="<?= e($p['title']??'') ?>" required>
  <select name="cat"><option value="">Uncategorized</option><?php foreach($cats as $c) echo '<option value="'.$c['id'].'"'.(($p['menu_id']??0)==$c['id']?' selected':'').'>'.e($c['name']).'</option>'; ?></select>
  <div class="linkbar"><input id="lt" placeholder="Clickable text"><input id="lu" placeholder="https://link-address"><button type="button" onclick="addLink()">Insert link</button></div>
  <textarea id="code" rows="3" placeholder="Code or command, e.g. ipconfig /flushdns" spellcheck="false" style="font-family:monospace"></textarea>
  <button type="button" onclick="addCode()">Insert code</button>
  <textarea id="body" name="body" rows="8" placeholder="Post content" required><?= e($p['body']??'') ?></textarea>
  <label>Cover image for the home page (optional)<input type="file" name="cover" accept="image/*"></label>
  <?php if($p && $p['cover']): ?><label class="check"><input type="checkbox" name="nocover"> Remove current cover</label><?php endif ?>
  <label>Photo or file (max 10 MB)<input type="file" name="file"></label>
  <?php if($p && $p['file']): ?><label>Current: <?= e($p['original']) ?> <input type="checkbox" name="nofile" style="width:auto"> remove</label><?php endif ?>
  <button><?= $p?'Save changes':'Publish' ?></button>
</form>
<h2>Posts</h2>
<?php $rows=run('SELECT * FROM posts'.($admin?'':' WHERE user_id=?').' ORDER BY pos, id DESC',$admin?[]:[$me['id']])->fetchAll();
foreach($rows as $i=>$r): ?>
<div class="row"><span><?= $i+1 ?>. <?= e($r['title']) ?></span><span class="acts">
<?php if($admin): ?><form method="post"><?php start('move',$r['id']) ?><input class="num" type="number" name="to" min="1" max="<?= count($rows) ?>" value="<?= $i+1 ?>" aria-label="Position"><button class="link">Move</button></form><?php endif ?>
<a href="?tab=posts&edit=<?= $r['id'] ?>">Edit</a><?php del('del_post',$r['id']) ?></span></div>
<?php endforeach;
elseif($tab==='pages'):
  $p=$edit?run('SELECT * FROM pages WHERE id=?',[$edit])->fetch():null; ?>
<form class="box" method="post" action="?tab=pages"><h2><?= $p?'Edit page':'Add page' ?></h2><?php start('page',$p['id']??0) ?>
  <input name="name" placeholder="Page name" value="<?= e($p['title']??'') ?>" required>
  <textarea name="body" rows="8" placeholder="Page content"><?= e($p['body']??'') ?></textarea><button>Save page</button></form>
<?php foreach(run('SELECT * FROM pages ORDER BY id') as $r): ?><div class="row"><span><?= e($r['title']) ?></span><span class="acts"><a href="?tab=pages&edit=<?= $r['id'] ?>">Edit</a><?php del('del_page',$r['id']) ?></span></div><?php endforeach;
elseif($tab==='cats'): ?>
<form class="box" method="post" enctype="multipart/form-data"><h2>Add category</h2><?php start('cat') ?>
  <input name="name" placeholder="Category name" required>
  <label>Photo (type an existing name to change its photo)<input type="file" name="photo" accept="image/*"></label><button>Save category</button></form>
<?php foreach($cats as $c): ?><div class="row"><span><?= e($c['name']) ?></span><?php del('del_cat',$c['id']) ?></div><?php endforeach;
elseif($tab==='home'): $picks=explode(',',setting('picks')); ?>
<form class="box" method="post"><h2>Home page</h2><?php start('home') ?>
  <input name="name" placeholder="Heading (optional)" value="<?= e(setting('title')) ?>">
  <textarea name="body" rows="4" placeholder="Intro text (optional)"><?= e(setting('text')) ?></textarea>
  <label class="check"><input type="checkbox" name="slider" <?= setting('slider','1')?'checked':'' ?>> Show post card slider</label>
  <label class="check"><input type="checkbox" name="cats" <?= setting('cats','1')?'checked':'' ?>> Show categories</label>
  <strong>Posts in the slider (none checked = first 8)</strong>
  <?php foreach(run('SELECT id,title FROM posts ORDER BY pos, id DESC') as $r) echo '<label class="check"><input type="checkbox" name="picks[]" value="'.$r['id'].'"'.(in_array($r['id'],$picks)?' checked':'').'> '.e($r['title']).'</label>'; ?>
  <label>Information box below Categories (for example, about this website)
  <select name="info"><option value="">None</option><?php foreach(['page'=>'pages','post'=>'posts'] as $type=>$table) foreach(run("SELECT id,title FROM $table ORDER BY id") as $r) echo '<option value="'.$type.':'.$r['id'].'"'.(setting('info')===$type.':'.$r['id']?' selected':'').'>'.ucfirst($type).': '.e($r['title']).'</option>'; ?></select></label>
  <label class="check"><input type="checkbox" name="ticker" <?= setting('ticker','1')?'checked':'' ?>> Show post title rows</label>
  <label>Heading above the title rows (empty = no heading)<input name="ticker_title" placeholder="e.g. Latest posts" value="<?= e(setting('ticker_title','Latest posts')) ?>"></label>
  <strong>Titles in the rows (untick to hide one)</strong>
  <?php $hide=explode(',',setting('hide')); foreach(run('SELECT id,title FROM posts ORDER BY pos, id DESC') as $r) echo '<input type="hidden" name="all[]" value="'.$r['id'].'"><label class="check"><input type="checkbox" name="show[]" value="'.$r['id'].'"'.(in_array($r['id'],$hide)?'':' checked').'> '.e($r['title']).'</label>'; ?>
  <button>Save home page</button></form>
<?php elseif($tab==='social'): ?>
<form class="box" method="post"><h2>Social media</h2><?php start('social') ?>
<?php foreach(['whatsapp'=>['WhatsApp','Number, e.g. 08123456789'],'telegram'=>['Telegram','t.me/username'],'github'=>['GitHub','github.com/username'],'instagram'=>['Instagram','instagram.com/username']] as $k=>$x): ?>
  <label class="check"><input type="checkbox" name="on[<?= $k ?>]" <?= setting("on_$k")?'checked':'' ?>> Show <?= $x[0] ?></label>
  <input name="url[<?= $k ?>]" placeholder="<?= $x[1] ?>" value="<?= e(setting("url_$k")) ?>">
<?php endforeach ?>
  <button>Save</button></form>
<?php elseif($tab==='design'):
  function opts($list,$cur){ foreach($list as $k=>$l) echo '<option value="'.$k.'"'.($k===$cur?' selected':'').'>'.$l.'</option>'; } ?>
<form class="box" method="post" enctype="multipart/form-data"><h2>Website logo</h2><?php start('logo') ?>
  <label>Show in the header<select name="mode"><?php opts(['image'=>'Logo image','text'=>'Text'],setting('logo_mode','image')) ?></select></label>
  <input name="name" placeholder="Website name (text logo)" value="<?= e(setting('logo_text',SITE_NAME)) ?>">
  <label>New logo image (PNG, JPG, WEBP or GIF)<input type="file" name="logo" accept="image/png,image/jpeg,image/webp,image/gif"></label>
  <?php if(setting('logo_img')): ?><label class="check"><input type="checkbox" name="reset"> Go back to the original logo</label><?php endif ?>
  <button>Save logo</button></form>
<form class="box" method="post" enctype="multipart/form-data"><h2>Footer</h2><?php start('design') ?>
  <textarea name="footer_text" rows="2" placeholder="Footer text"><?= e(setting('footer_text',date('Y').' '.SITE_NAME)) ?></textarea>
  <label>Footer style<select name="footer_style" onchange="document.getElementById('wc').hidden=this.value!=='wave'"><?php opts(['normal'=>'Normal','wave'=>'Water wave','dark'=>'Dark'],setting('footer_style','normal')) ?></select></label>
  <label id="wc"<?= setting('footer_style')==='wave'?'':' hidden' ?>>Wave colour code (empty = default)<input name="wave_color" placeholder="#1463d9" value="<?= e(setting('wave_color')) ?>"></label>
  <h2>About section</h2>
  <label class="check"><input type="checkbox" name="about_on" <?= setting('about_on')?'checked':'' ?>> Show on the home page, above the footer</label>
  <input name="name" placeholder="Title, e.g. About us" value="<?= e(setting('about_title')) ?>">
  <textarea name="body" rows="6" placeholder="About text"><?= e(setting('about_text')) ?></textarea>
  <label>Layout<select name="layout"><?php opts(['right'=>'Text left, photo right','left'=>'Photo left, text right','bg'=>'Text on top of the photo'],setting('about_layout','right')) ?></select></label>
  <label>Photo<input type="file" name="photo" accept="image/*"></label>
  <?php if(setting('about_img')): ?><label class="check"><input type="checkbox" name="nophoto"> Remove current photo</label><?php endif ?>
  <button>Save</button></form>
<?php elseif($tab==='menu'): $items=menu_items(); $keys=array_values(array_intersect(menu_keys(),array_keys($items))); ?>
<form class="box" method="post"><h2>Add menu item</h2><?php start('add_link') ?>
  <input name="name" placeholder="Menu name" required>
  <select name="to"><option value="">Manual link (type it below)</option><?php foreach(['page'=>['Page','SELECT id,title AS t FROM pages ORDER BY id'],'post'=>['Post','SELECT id,title AS t FROM posts ORDER BY pos, id DESC'],'cat'=>['Category','SELECT id,name AS t FROM menus ORDER BY name']] as $type=>$q) foreach(run($q[1]) as $r) echo '<option value="'.$type.':'.$r['id'].'">'.$q[0].': '.e($r['t']).'</option>'; ?></select>
  <input name="url" placeholder="https://link-address (for a manual link)">
  <button>Add to menu</button></form>
<?php foreach(run('SELECT * FROM links ORDER BY id') as $r): ?><div class="row"><span><?= e($r['name']) ?> <small><?= e($r['url']) ?></small></span><?php del('del_link',$r['id']) ?></div><?php endforeach ?>
<form class="box" method="post"><h2>Menu</h2><?php start('menu') ?>
  <p>Tick what appears in the menu. The number sets the order.</p>
  <?php $n=count($keys); foreach(array_merge($keys,array_diff(array_keys($items),$keys)) as $i=>$k) echo '<div class="check"><input class="num" type="number" name="ord['.$k.']" value="'.($i+1).'" aria-label="Order"><label class="check"><input type="checkbox" name="on[]" value="'.$k.'"'.(in_array($k,$keys)?' checked':'').'> '.e($items[$k][0]).' <small>'.(strpos($k,'page:')===0?'page':(strpos($k,'cat:')===0?'category':'')).'</small></label></div>'; ?>
  <button>Save menu</button></form>
<?php else: ?>
<form class="box" method="post"><h2>Add member</h2><?php start('member') ?>
  <input name="name" placeholder="Username" required><input name="password" type="password" placeholder="Password (min. 8 characters)" autocomplete="new-password" required><button>Add member</button></form>
<?php foreach(run("SELECT * FROM users WHERE role='member'") as $u): ?><div class="row"><span><?= e($u['name']) ?></span><?php del('del_member',$u['id']) ?></div><?php endforeach;
endif ?>
<details class="pw"><summary>Change my password</summary>
<form class="box" method="post"><?php start('password') ?>
  <input type="password" name="old" placeholder="Current password" autocomplete="current-password" required>
  <input type="password" name="new" placeholder="New password (min. 8 characters)" autocomplete="new-password" required>
  <button>Change password</button></form></details>
</main>
<script>
function addCode(){
  const b=document.getElementById('body'), c=document.getElementById('code'), v=c.value.replace(/^\n+|\s+$/g,'');
  if(!v){c.focus();return;}
  b.setRangeText('\n```\n'+v+'\n```\n', b.selectionStart, b.selectionEnd, 'end');
  c.value=''; b.focus();
}
function addLink(){
  const b=document.getElementById('body'), t=document.getElementById('lt'), u=document.getElementById('lu');
  let url=u.value.trim(); if(!url){u.focus();return;}
  if(!/^https?:\/\//i.test(url)) url='https://'+url;
  url=url.replace(/ /g,'%20').replace(/\(/g,'%28').replace(/\)/g,'%29');
  const text=(t.value.trim()||b.value.slice(b.selectionStart,b.selectionEnd)||'Click here').replace(/[\[\]\n]/g,' ');
  b.setRangeText('['+text+']('+url+')', b.selectionStart, b.selectionEnd, 'end');
  t.value=u.value=''; b.focus();
}
</script>
