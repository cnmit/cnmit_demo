<?php
return [
 'dsn'=>getenv('DB_DSN') ?: 'sqlite:'.dirname(__DIR__).'/data/story.sqlite',
 'user'=>getenv('DB_USER') ?: '',
 'password'=>getenv('DB_PASSWORD') ?: '',
 'name'=>'讲好中国故事网',
];
