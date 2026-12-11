<?php
require __DIR__.'/../app/bootstrap.php';post_only();session_boot();try{check_csrf();}catch(DomainException){http_response_code(403);exit('Invalid session');}$_SESSION=[];session_destroy();redirect('admin/login.php');
