<?php
// Membuat / memperbarui database. Aman dijalankan berulang kali.
require 'config.php';
try{$pdo=new PDO('mysql:host='.DB_HOST.';charset=utf8mb4',DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);}catch(PDOException $x){dbfail($x->getMessage());}
$pdo->exec("CREATE DATABASE IF NOT EXISTS `".DB_NAME."` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `".DB_NAME."`");
function hasCol($pdo,$t,$c){return (bool)$pdo->query("SHOW COLUMNS FROM `$t` LIKE '$c'")->fetch();}
function hasTbl($pdo,$t){return (bool)$pdo->query("SHOW TABLES LIKE '$t'")->fetch();}
if(hasTbl($pdo,'cart')&&!hasCol($pdo,'cart','variant_id'))$pdo->exec("DROP TABLE cart");
$pdo->exec("CREATE TABLE IF NOT EXISTS users(id INT AUTO_INCREMENT PRIMARY KEY,nama VARCHAR(100) NOT NULL,email VARCHAR(100) NOT NULL UNIQUE,password VARCHAR(255) NOT NULL,role ENUM('pembeli','penjual','admin') NOT NULL DEFAULT 'pembeli',toko VARCHAR(100),tipe ENUM('B2C','C2C'),kota VARCHAR(60),alamat TEXT,hp VARCHAR(20),created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
$pdo->exec("CREATE TABLE IF NOT EXISTS products(id INT AUTO_INCREMENT PRIMARY KEY,seller_id INT NOT NULL,nama VARCHAR(150) NOT NULL,harga INT NOT NULL,kategori VARCHAR(30) NOT NULL,stok INT NOT NULL DEFAULT 0,deskripsi TEXT,foto VARCHAR(100),emoji VARCHAR(8) DEFAULT '🍪',terjual INT NOT NULL DEFAULT 0,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(seller_id) REFERENCES users(id) ON DELETE CASCADE)");
if(!hasCol($pdo,'products','terjual'))$pdo->exec("ALTER TABLE products ADD terjual INT NOT NULL DEFAULT 0");
$pdo->exec("CREATE TABLE IF NOT EXISTS variants(id INT AUTO_INCREMENT PRIMARY KEY,product_id INT NOT NULL,nama VARCHAR(80) NOT NULL,harga INT NOT NULL,stok INT NOT NULL DEFAULT 0,FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE)");
$pdo->exec("CREATE TABLE IF NOT EXISTS cart(id INT AUTO_INCREMENT PRIMARY KEY,user_id INT NOT NULL,product_id INT NOT NULL,variant_id INT NOT NULL DEFAULT 0,qty INT NOT NULL DEFAULT 1,UNIQUE KEY upv(user_id,product_id,variant_id),FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE)");
$pdo->exec("CREATE TABLE IF NOT EXISTS orders(id INT AUTO_INCREMENT PRIMARY KEY,kode VARCHAR(20) NOT NULL,user_id INT NOT NULL,seller_id INT NOT NULL,total INT NOT NULL,ongkir INT NOT NULL DEFAULT 0,diskon INT NOT NULL DEFAULT 0,status VARCHAR(30) NOT NULL DEFAULT 'Menunggu Pembayaran',pay_status VARCHAR(20) NOT NULL DEFAULT 'Belum Dibayar',kurir VARCHAR(30),bayar VARCHAR(40),va VARCHAR(40),resi VARCHAR(40),paid_at DATETIME NULL,penerima VARCHAR(100),alamat TEXT,hp VARCHAR(20),created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,FOREIGN KEY(seller_id) REFERENCES users(id) ON DELETE CASCADE)");
if(!hasCol($pdo,'orders','pay_status')){
 $pdo->exec("ALTER TABLE orders MODIFY status VARCHAR(30) NOT NULL DEFAULT 'Menunggu Pembayaran'");
 $pdo->exec("ALTER TABLE orders ADD pay_status VARCHAR(20) NOT NULL DEFAULT 'Belum Dibayar', ADD va VARCHAR(40), ADD resi VARCHAR(40), ADD paid_at DATETIME NULL");
 $pdo->exec("UPDATE orders SET status='Dikemas' WHERE status IN ('Menunggu','Diproses')");
 $pdo->exec("UPDATE orders SET pay_status='Dibayar' WHERE status IN ('Dikemas','Dikirim','Selesai')");}
$pdo->exec("CREATE TABLE IF NOT EXISTS order_items(id INT AUTO_INCREMENT PRIMARY KEY,order_id INT NOT NULL,product_id INT,variant_id INT NOT NULL DEFAULT 0,nama VARCHAR(150) NOT NULL,varian VARCHAR(80),harga INT NOT NULL,qty INT NOT NULL,FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE)");
if(!hasCol($pdo,'order_items','varian'))$pdo->exec("ALTER TABLE order_items ADD variant_id INT NOT NULL DEFAULT 0, ADD varian VARCHAR(80)");
$pdo->exec("CREATE TABLE IF NOT EXISTS order_log(id INT AUTO_INCREMENT PRIMARY KEY,order_id INT NOT NULL,ket VARCHAR(200) NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE)");
$pdo->exec("CREATE TABLE IF NOT EXISTS reviews(id INT AUTO_INCREMENT PRIMARY KEY,product_id INT NOT NULL,user_id INT NULL,nama VARCHAR(80) NOT NULL,rating TINYINT NOT NULL,komentar VARCHAR(300),created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,UNIQUE KEY pu(product_id,user_id),FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE)");

if($pdo->query("SELECT COUNT(*) FROM users")->fetchColumn()==0){
 $iu=$pdo->prepare("INSERT INTO users(nama,email,password,role,toko,tipe,kota,alamat,hp) VALUES(?,?,?,?,?,?,?,?,?)");
 foreach([['Admin Jajan Nusantara','admin@jajan.id','admin123','admin',null,null,null,null,null],
 ['Tim Official','official@jajan.id','official123','penjual','Jajan Nusantara Official','B2C','Jakarta',null,null],
 ['Bu Sari','sari@jajan.id','sari123','penjual','Dapur Bu Sari','C2C','Malang',null,null],
 ['Pak Dedi','dedi@jajan.id','dedi123','penjual','Oleh-Oleh Pak Dedi','C2C','Yogyakarta',null,null],
 ['Siti Pembeli','pembeli@jajan.id','pembeli123','pembeli',null,null,null,'Jl. Merdeka No. 10, Bandung','081234567890']] as $r){$r[2]=password_hash($r[2],PASSWORD_DEFAULT);$iu->execute($r);}
}
// Katalog contoh: [penjual, nama, kategori, emoji, deskripsi, terjual, "varian|harga|stok;..."]
$SID=[];foreach(['o'=>'official@jajan.id','s'=>'sari@jajan.id','d'=>'dedi@jajan.id'] as $k=>$em)$SID[$k]=(int)$pdo->query("SELECT id FROM users WHERE email='$em'")->fetchColumn();
$M=[
['o','Dodol Garut Rasa Durian 500g','Manis','🍬','Dodol kenyal manis beraroma durian asli. Tahan 3 bulan.',2100,'Rasa Durian|35000|60;Rasa Original|32000|50;Rasa Nangka|33000|40'],
['o','Lapis Legit Original 20x10','Kue Basah','🍰','Lapis legit 18 lapis, mentega asli dan rempah pilihan.',530,'Ukuran 10x10|55000|20;Ukuran 20x10|95000|25;Ukuran 20x20|170000|10'],
['o','Bakpia Pathok Kacang Hijau (isi 20)','Kue Basah','🥠','Bakpia khas Jogja dengan isian lembut.',1900,'Kacang Hijau|38000|80;Keju|42000|50;Cokelat|42000|45'],
['s','Keripik Tempe Sagu 250g','Gurih','🍘','Keripik tempe tipis renyah, tanpa pengawet.',1240,'Original|22000|70;Pedas|23000|60;Daun Jeruk|24000|40'],
['s','Keripik Singkong Balado 200g','Gurih','🌶️','Singkong goreng renyah dengan bumbu balado pedas manis.',3400,'Level 1|18000|90;Level 3|18000|70;Level 5|19000|50'],
['s','Apel Malang Kering 150g','Manis','🍎','Camilan apel Malang kering, manis alami.',420,'Isi 150g|28000|40;Isi 300g|52000|25'],
['d','Bika Ambon Pandan','Kue Basah','🥮','Bika ambon bertekstur sarang lebah, wangi pandan.',870,'Kecil|48000|35;Besar|85000|20'],
['d','Nastar Premium 500g (toples)','Kue Kering','🥧','Nastar selai nanas, lumer di mulut.',760,'Toples 250g|48000|30;Toples 500g|85000|30;Toples 1kg|160000|15'],
['d','Emping Melinjo Pedas Manis 250g','Gurih','🥜','Emping garing dengan bumbu pedas manis khas Cirebon.',760,'Pedas Manis|42000|55;Original Asin|40000|40;Balado|43000|30'],
['d','Getuk Lindri Warna Warni','Manis','🍡','Getuk lembut tiga warna dengan parutan kelapa.',420,'Isi 10|25000|20;Isi 20|47000|15'],
['s','Basreng Pedas Daun Jeruk','Pedas','🔥','Baso goreng renyah dengan bumbu pedas daun jeruk yang bikin nagih.',2650,'100g|15000|60;250g|32000|45;500g|58000|30'],
['s','Seblak Kering Pedas Level','Pedas','🌶️','Kerupuk seblak kering bumbu cikur, pedasnya nampol.',1880,'Level 3 100g|14000|50;Level 5 100g|14000|50;Level 5 250g|32000|30'],
['d','Cireng Isi Ayam Geprek','Asinan Pedas','🥟','Cireng isi ayam suwir sambal geprek, frozen siap goreng.',1420,'Isi 10|28000|40;Isi 20|52000|25'],
['o','Asinan Bogor Sayur Kuah Pedas','Asinan Pedas','🥗','Asinan sayur segar dengan kuah cuka pedas khas Bogor.',640,'Porsi 1 orang|22000|30;Porsi keluarga|58000|15'],
['s','Kunyit Asam Segar Botol','Asam-Segar','🥤','Jamu kunyit asam tanpa pengawet, asam segar menyehatkan.',1150,'250ml|12000|60;500ml|22000|40;1 Liter|40000|25'],
['d','Manisan Belimbing Wuluh','Asam-Segar','🍋','Belimbing wuluh asam segar, cocok untuk camilan.',380,'Isi 150g|16000|40;Isi 300g|29000|25'],
['o','Wedang Jahe Instan Rempah','Hangat Berempah','☕','Minuman jahe rempah hangat: jahe, serai, kayu manis, cengkeh.',1730,'Box isi 5|18000|70;Box isi 10|34000|50;Box isi 20|64000|30'],
['s','Bandrek Susu Serbuk','Hangat Berempah','🫖','Bandrek khas Sunda dengan susu, hangatkan badan di malam hari.',910,'Sachet isi 5|20000|50;Sachet isi 10|38000|30'],
['d','Rujak Buah Bumbu Kacang Pedas','Asam-Manis-Pedas','🍍','Rujak buah serut dengan bumbu kacang gula merah, asam manis pedas.',1260,'Small 300g|18000|40;Large 600g|32000|30'],
['o','Manisan Mangga Pedas Nano-Nano','Asam-Manis-Pedas','🥭','Mangga muda dengan bumbu asam, manis, dan pedas.',1570,'Isi 250g|20000|45;Isi 500g|36000|30'],
['s','Kerupuk Kulit Krispi Balado','Krispi/Renyah','🍟','Kerupuk kulit garing dengan bumbu balado.',2240,'Kecil 100g|17000|60;Sedang 250g|38000|40;Besar 500g|70000|20'],
['d','Rengginang Ketan Wijen','Krispi/Renyah','🍘','Rengginang ketan renyah bertabur wijen.',690,'Isi 10|20000|50;Isi 25|45000|30'],
['o','Brownies Lumer Cokelat Belgia','Lumer/Meleleh','🍫','Brownies fudgy dengan cokelat yang lumer di tengah.',2890,'Small 10x10|35000|40;Medium 15x15|65000|30;Large 20x20|110000|20'],
['d','Molen Pisang Cokelat Keju','Lumer/Meleleh','🥐','Molen renyah isi pisang, cokelat, dan keju yang meleleh.',1330,'Isi 6|30000|40;Isi 12|56000|25'],
['s','Cilok Bumbu Kacang Kenyal','Kenyal/Aci','🍡','Cilok aci kenyal dengan bumbu kacang pedas gurih.',1980,'Isi 20|18000|60;Isi 40|34000|35'],
['d','Cenil Warna-Warni Gula Kelapa','Kenyal/Aci','🍬','Cenil kenyal manis dengan taburan kelapa dan gula merah.',540,'Porsi kecil|14000|40;Porsi besar|26000|25'],
['o','Es Cendol Dawet Botol','Dingin/Menyegarkan','🥤','Cendol santan gula aren siap minum, paling nikmat disajikan dingin.',1640,'250ml|13000|60;500ml|24000|40;1 Liter|44000|20'],
['s','Es Teler Cup Segar','Dingin/Menyegarkan','🍧','Es teler alpukat, nangka, dan kelapa muda dengan susu.',1020,'Cup Reguler|15000|50;Cup Jumbo|24000|30'],
['d','Bakso Aci Kuah Pedas Instan','Berkuah','🍜','Bakso aci kenyal dengan kuah pedas gurih, tinggal seduh.',2310,'Original|16000|60;Level Pedas|17000|50;Paket 3 Pcs|46000|30'],
['o','Soto Ayam Bumbu Instan','Berkuah','🍲','Bumbu soto ayam lengkap dengan bawang goreng dan koya.',880,'Isi 2 Porsi|15000|50;Isi 6 Porsi|40000|30'],
['s','Bakwan Sayur Frozen Crispy','Gorengan','🧆','Bakwan sayur frozen, tinggal goreng, garing di luar lembut di dalam.',1450,'Isi 10|24000|45;Isi 20|44000|30'],
['d','Tahu Walik Isi Ayam','Gorengan','🍢','Tahu walik isi ayam bumbu, digoreng garing.',970,'Isi 10|26000|40;Isi 20|48000|25'],
['o','Bolu Kukus Mekar Pelangi','Kukus/Panggang','🧁','Bolu kukus mekar lembut warna-warni, tanpa pengawet.',1790,'Isi 6|22000|50;Isi 12|40000|35'],
['d','Lemper Ayam Bakar','Kukus/Panggang','🥟','Lemper ketan isi ayam suwir, dibakar dengan daun pisang.',1090,'Isi 5|20000|40;Isi 10|38000|30']];
$fp=$pdo->prepare("SELECT id FROM products WHERE nama=?");
$ip=$pdo->prepare("INSERT INTO products(seller_id,nama,harga,kategori,stok,deskripsi,emoji,terjual) VALUES(?,?,?,?,?,?,?,?)");
$iv=$pdo->prepare("INSERT INTO variants(product_id,nama,harga,stok) VALUES(?,?,?,?)");
$ir=$pdo->prepare("INSERT INTO reviews(product_id,user_id,nama,rating,komentar,created_at) VALUES(?,NULL,?,?,?,?)");
$NM=['Rina','Budi','Dewi','Agus','Sri','Fajar','Maya','Hendra','Nuraini','Andi','Lilis','Rizky','Putri','Doni'];
$CM=[5=>['Enak banget, rasanya otentik dan bumbunya pas!','Packing rapi dan aman, pengiriman cepat. Pasti repeat order.','Porsinya pas, sesuai deskripsi. Keluarga suka semua.','Rasanya mantap, tidak mengecewakan. Recommended seller!'],
4=>['Enak, cuma pengirimannya agak lama. Overall puas.','Rasa oke, kemasan bagus. Lain kali coba varian lain.','Lumayan enak untuk harganya, sesuai ekspektasi.'],3=>['Rasanya biasa saja, tapi packing aman.']];
foreach($M as $m){
 $fp->execute([$m[1]]);$pid=$fp->fetchColumn();
 if(!$pid){$vs=array_map(function($x){return explode('|',$x);},explode(';',$m[6]));$ip->execute([$SID[$m[0]],$m[1],min(array_column($vs,1)),$m[2],array_sum(array_column($vs,2)),$m[4],$m[3],$m[5]]);$pid=$pdo->lastInsertId();}
 if(!$pdo->query("SELECT COUNT(*) FROM variants WHERE product_id=$pid")->fetchColumn()){
  $vs=array_map(function($x){return explode('|',$x);},explode(';',$m[6]));foreach($vs as $v)$iv->execute([$pid,$v[0],$v[1],$v[2]]);
  $pdo->prepare("UPDATE products SET harga=?,stok=?,terjual=? WHERE id=?")->execute([min(array_column($vs,1)),array_sum(array_column($vs,2)),$m[5],$pid]);}
 if(!$pdo->query("SELECT COUNT(*) FROM reviews WHERE product_id=$pid")->fetchColumn()){
  for($k=0,$n=mt_rand(3,6);$k<$n;$k++){$r=mt_rand(1,100);$rt=$r<=55?5:($r<=90?4:3);$w=$NM[array_rand($NM)];$mk=strtolower($w[0]).str_repeat('*',max(1,strlen($w)-2)).strtolower(substr($w,-1));
   $ir->execute([$pid,$mk,$rt,$CM[$rt][array_rand($CM[$rt])],date('Y-m-d H:i:s',time()-mt_rand(1,60)*86400)]);}}
}
$_SESSION['dbv']=1;
echo "<meta http-equiv='refresh' content='2;url=index.php'><body style='font-family:sans-serif;max-width:560px;margin:60px auto'><h3>Instalasi berhasil.</h3><p>Database <b>".DB_NAME."</b> sudah siap.</p><p><a href='index.php'>Buka website</a></p>";
