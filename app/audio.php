<?php
declare(strict_types=1);
function audio_fields(): array {
 $title=text_input('title',180);$reference=text_input('reference',120);$language=text_input('language',20);$topic=text_input('topic',80,false);$verse=text_input('verse_text',6000,false);
 if(!in_array($language,['English','Kannada','Hindi'],true))throw new DomainException('Choose an audio language.');
 return [$title,$reference,$language,$topic,$verse,isset($_POST['published'])?1:0];
}
function accept_audio(array $file): array {
 if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)throw new DomainException('Upload failed. Choose an MP3 or WAV within the server upload limit.');
 if(!is_uploaded_file($file['tmp_name']))throw new DomainException('Invalid upload.');
 $size=filesize($file['tmp_name']);$max=min(25*1024*1024,(int)(config()['max_audio_bytes']??25*1024*1024));
 if($size<16||$size>$max)throw new DomainException('Audio must be between 16 bytes and 25 MB.');
 $ext=strtolower(pathinfo($file['name'],PATHINFO_EXTENSION));
 $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
 $allowed=['mp3'=>['audio/mpeg','audio/mp3'],'wav'=>['audio/x-wav','audio/wav','audio/vnd.wave']];
 if(!isset($allowed[$ext])||!in_array($mime,$allowed[$ext],true))throw new DomainException('Only genuine MP3 or WAV audio files are accepted.');
 $filename=bin2hex(random_bytes(24)).'.'.$ext;
 $dir=config()['storage_path'].'/audio'; if(!is_dir($dir)&&!mkdir($dir,0700,true))throw new RuntimeException('Cannot create audio directory');
 if(!move_uploaded_file($file['tmp_name'],$dir.'/'.$filename))throw new RuntimeException('Cannot store upload');
 chmod($dir.'/'.$filename,0600);return [$filename,$ext==='mp3'?'audio/mpeg':'audio/wav',$size];
}
// Returns an inclusive range or throws for malformed/unsatisfiable requests.
function audio_range(?string $range,int $size): array {
 if($range===null)return [0,$size-1,false];
 if(!preg_match('/^bytes=(\d*)-(\d*)$/',$range,$m)||($m[1]===''&&$m[2]===''))throw new DomainException('Invalid range');
 if($m[1]===''){ $suffix=(int)$m[2];if($suffix<=0)throw new DomainException('Invalid range');$start=max(0,$size-$suffix);$end=$size-1; }
 else{$start=(int)$m[1];$end=$m[2]===''?$size-1:min((int)$m[2],$size-1);}
 if($start>=$size||$start>$end)throw new DomainException('Invalid range');return [$start,$end,true];
}
