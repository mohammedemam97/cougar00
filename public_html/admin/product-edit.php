<?php
require_once __DIR__ . '/_layout.php'; require_product_manager();
$pdo=db(); $id=(int)($_GET['id']??0); $error=''; $ok='';
$p=['name'=>'','brand'=>'','category'=>'','sku'=>'','price'=>'','original_price'=>'','stock_qty'=>0,'rating'=>0,'reviews'=>0,'image'=>'','badge'=>'','featured'=>0,'active'=>1,'description'=>'','specs_json'=>'{}'];
if($id){$s=$pdo->prepare('SELECT * FROM products WHERE id=?');$s->execute([$id]);$found=$s->fetch();if(!$found){http_response_code(404);exit('Product not found');}$p=$found;}
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  verify_csrf();
  $fields=['name','brand','category','sku','badge','description']; foreach($fields as $f)$p[$f]=trim((string)($_POST[$f]??''));
  $p['price']=(float)($_POST['price']??0); $p['original_price']=($_POST['original_price']??'')!==''?(float)$_POST['original_price']:null; $p['stock_qty']=max(0,(int)($_POST['stock_qty']??0)); $p['rating']=min(5,max(0,(float)($_POST['rating']??0))); $p['reviews']=max(0,(int)($_POST['reviews']??0)); $p['featured']=isset($_POST['featured'])?1:0; $p['active']=isset($_POST['active'])?1:0;
  $specKeys=['processor','ram','storage','display','gpu','battery','weight','os']; $specs=[]; foreach($specKeys as $k){$v=trim((string)($_POST['spec_'.$k]??''));if($v!=='')$specs[$k]=$v;} $p['specs_json']=json_encode($specs,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
  $p['image']=trim((string)($_POST['image']??$p['image']));
  if($p['image']!==''){
    $img=$p['image'];
    $isLocal=(bool)preg_match('#^(?:assets/|uploads/products/)[A-Za-z0-9._/\-]+$#',$img);
    $isHttps=filter_var($img,FILTER_VALIDATE_URL) && str_starts_with(strtolower($img),'https://');
    if(!$isLocal && !$isHttps) throw new RuntimeException('Image URL must use HTTPS or a local assets/uploads path.');
  }
  if(!empty($_FILES['image_file']['name'])){
    if($_FILES['image_file']['error']!==UPLOAD_ERR_OK)throw new RuntimeException('Image upload failed.');
    if($_FILES['image_file']['size']>5*1024*1024)throw new RuntimeException('Image must be under 5MB.');
    $finfo=new finfo(FILEINFO_MIME_TYPE);$mime=$finfo->file($_FILES['image_file']['tmp_name']);$ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??null;if(!$ext)throw new RuntimeException('Use JPG, PNG or WEBP images.');
    $file='product-'.time().'-'.bin2hex(random_bytes(4)).'.'.$ext;$dest=__DIR__.'/../uploads/products/'.$file;if(!move_uploaded_file($_FILES['image_file']['tmp_name'],$dest))throw new RuntimeException('Could not save image.');$p['image']='uploads/products/'.$file;
  }
  if(!$p['name']||$p['price']<=0)throw new RuntimeException('Product name and valid price are required.');
  if($id){$st=$pdo->prepare('UPDATE products SET name=?,brand=?,category=?,sku=?,price=?,original_price=?,stock_qty=?,rating=?,reviews=?,image=?,badge=?,featured=?,active=?,description=?,specs_json=? WHERE id=?');$st->execute([$p['name'],$p['brand'],$p['category'],$p['sku'],$p['price'],$p['original_price'],$p['stock_qty'],$p['rating'],$p['reviews'],$p['image'],$p['badge'],$p['featured'],$p['active'],$p['description'],$p['specs_json'],$id]);$ok='Product updated.';}
  else{$st=$pdo->prepare('INSERT INTO products(name,brand,category,sku,price,original_price,stock_qty,rating,reviews,image,badge,featured,active,description,specs_json) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');$st->execute([$p['name'],$p['brand'],$p['category'],$p['sku'],$p['price'],$p['original_price'],$p['stock_qty'],$p['rating'],$p['reviews'],$p['image'],$p['badge'],$p['featured'],$p['active'],$p['description'],$p['specs_json']]);$id=(int)$pdo->lastInsertId();$ok='Product created.';}
 }catch(Throwable $e){$error=$e->getMessage();}
}
$specs=json_decode($p['specs_json']??'{}',true)?:[];
admin_header($id?'Edit Product':'Add Product','products');
?>
<?php if($ok):?><div class="notice ok"><?=h($ok)?></div><?php endif;?><?php if($error):?><div class="notice err"><?=h($error)?></div><?php endif;?>
<form class="card panel" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="id" value="<?=h($id)?>"><div class="form-grid">
<div class="field full"><label>Product Name</label><input name="name" value="<?=h($p['name'])?>" required></div>
<div class="field"><label>Brand</label><input name="brand" value="<?=h($p['brand'])?>" placeholder="Apple, Samsung, HP, Dell..."></div><div class="field"><label>Category</label><select name="category" required><option value="">Select category</option><?php foreach(['Laptops','Mobiles','Accessories'] as $cat):?><option value="<?=h($cat)?>" <?=$p['category']===$cat?'selected':''?>><?=h($cat)?></option><?php endforeach;?></select></div>
<div class="field"><label>SKU</label><input name="sku" value="<?=h($p['sku'])?>"></div><div class="field"><label>Badge</label><input name="badge" value="<?=h($p['badge'])?>" placeholder="Best Seller"></div>
<div class="field"><label>Price (AED)</label><input type="number" step="0.01" min="0" name="price" value="<?=h($p['price'])?>" required></div><div class="field"><label>Old Price (AED)</label><input type="number" step="0.01" min="0" name="original_price" value="<?=h($p['original_price'])?>"></div>
<div class="field"><label>Stock Quantity</label><input type="number" min="0" name="stock_qty" value="<?=h($p['stock_qty'])?>"></div><div class="field"><label>Rating / Reviews</label><div class="actions"><input style="width:110px" type="number" step="0.1" min="0" max="5" name="rating" value="<?=h($p['rating'])?>"><input style="width:130px" type="number" min="0" name="reviews" value="<?=h($p['reviews'])?>"></div></div>
<div class="field full"><label>Image URL</label><input name="image" value="<?=h($p['image'])?>" placeholder="https://... or uploads/products/..."><small class="muted">Or upload a local product image below.</small></div><div class="field full"><label>Upload Image</label><input type="file" name="image_file" accept="image/jpeg,image/png,image/webp"></div>
<div class="field full"><label>Description</label><textarea name="description"><?=h($p['description'])?></textarea></div>
<?php foreach(['processor','ram','storage','display','gpu','battery','weight','os'] as $k):?><div class="field"><label><?=h(ucfirst($k))?></label><input name="spec_<?=$k?>" value="<?=h($specs[$k]??'')?>"></div><?php endforeach;?>
<div class="field full"><div class="actions"><label><input type="checkbox" name="featured" <?=$p['featured']?'checked':''?>> Featured</label><label><input type="checkbox" name="active" <?=$p['active']?'checked':''?>> Active / visible in store</label></div></div>
</div><div class="actions" style="margin-top:20px"><button class="btn btn-green" type="submit">Save Product</button><a class="btn btn-light" href="products.php">Back</a><?php if($id && is_full_admin()):?><button class="btn btn-danger" type="submit" formaction="product-delete.php" onclick="return confirm('Delete this product?')">Delete</button><?php endif;?></div></form>
<?php admin_footer(); ?>
