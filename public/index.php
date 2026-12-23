<?php
require __DIR__.'/../vendor/autoload.php';
use Illuminate\Container\Container;
use Illuminate\Events\Dispatcher;
use Illuminate\Routing\Router;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
$c=new Container();$router=new Router(new Dispatcher($c),$c);
function db(){return new PDO('mysql:host='.(getenv('DB_HOST')?:'127.0.0.1').';dbname='.(getenv('DB_NAME')?:'appdb').';charset=utf8mb4',getenv('DB_USER')?:'appuser',getenv('DB_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);}
function esc($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
$router->get('/health',fn()=>new Response('ok'));
$router->get('/',function(){ $d=db();$d->exec('CREATE TABLE IF NOT EXISTS products(id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(100) NOT NULL,price DECIMAL(10,2) NOT NULL)');$html='<!doctype html><meta name="viewport" content="width=device-width"><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><main class="container py-5"><h1>Product Catalogue</h1><form method="post" class="d-flex gap-2 my-4"><input class="form-control" name="name" required maxlength="100" placeholder="Product"><input class="form-control" name="price" type="number" min="0" step=".01" required placeholder="Price"><button class="btn btn-primary">Add</button></form><table class="table"><tr><th>Product</th><th>Price</th></tr>';foreach($d->query('SELECT * FROM products ORDER BY id DESC') as $r){$html.='<tr><td>'.esc($r['name']).'</td><td>'.esc($r['price']).'</td></tr>';}return new Response($html.'</table></main>');});
$router->post('/',function(){ $r=Request::capture();$name=$r->input('name');$price=$r->input('price');if(!is_string($name)||!strlen(trim($name))||strlen($name)>100||!is_numeric($price)||$price<0||$price>99999999.99)return new Response('Invalid product',400);$d=db();$d->exec('CREATE TABLE IF NOT EXISTS products(id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(100) NOT NULL,price DECIMAL(10,2) NOT NULL)');$d->prepare('INSERT INTO products(name,price) VALUES (?,?)')->execute([$name,$price]);return new Response('',303,['Location'=>'/']);});
$router->dispatch(Request::capture())->send();
