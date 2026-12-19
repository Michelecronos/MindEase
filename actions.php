<?php
require __DIR__.'/bootstrap.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit;}
verify_csrf();
$action=$_POST['action']??'';$key=current_key();$uid=require_user();
try{
if($action==='stress'){
 $level=filter_var($_POST['level']??null,FILTER_VALIDATE_INT);$phase=$_POST['phase']??'daily';
 if($level===false||$level<1||$level>10||!in_array($phase,['daily','before','after'],true))throw new Exception('Invalid stress entry');
 $triggers=substr(trim((string)($_POST['triggers']??'')),0,500);$note=substr(trim((string)($_POST['note']??'')),0,2000);
 $bookingId=filter_var($_POST['booking_id']??null,FILTER_VALIDATE_INT)?:null;
 if($phase!=='daily'){
  if(!$bookingId)throw new Exception('Choose your wellbeing booking first');
  $q=$db->prepare("SELECT id FROM bookings WHERE id=? AND session_key=? AND kind IN ('wellbeing','combined') AND status!='cancelled'");$q->execute([$bookingId,$key]);if(!$q->fetch())throw new Exception('Booking not found');
 }else{$bookingId=null;}
 $q=$db->prepare('INSERT INTO stress_entries(session_key,level,triggers,note,phase,booking_id,user_id) VALUES (?,?,?,?,?,?,?)');$q->execute([$key,$level,$triggers,$note,$phase,$bookingId,$uid]);
 $_SESSION['notice']='Stress check-in saved.';
}elseif($action==='book'){
 $kind=$_POST['kind']??'';$date=$_POST['booking_date']??'';$time=$_POST['start_time']??'';
 if(!in_array($kind,['lunch','wellbeing','combined'],true)||!valid_date($date)||!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/',$time))throw new Exception('Invalid booking');
 if($date<date('Y-m-d')||date('N',strtotime($date))>5)throw new Exception('Choose a future working day (Monday–Friday)');
 $mins=['lunch'=>30,'wellbeing'=>60,'combined'=>90][$kind];$start=strtotime($date.' '.$time);$end=$start+$mins*60;
 if(date('Y-m-d',$end)!==$date)throw new Exception('Session must end on the same day');
 $db->beginTransaction();
 // Serialize bookings for this anonymous visitor while checking allowances.
 $db->query('SELECT GET_LOCK('.$db->quote('mindease_'.hash('sha256',$key)).',10)');
 $q=$db->prepare("SELECT * FROM bookings WHERE session_key=? AND status!='cancelled' AND booking_date BETWEEN ? AND ? FOR UPDATE");
 $monday=date('Y-m-d',strtotime($date.' monday this week'));$sunday=date('Y-m-d',strtotime($monday.' +6 days'));
 $q->execute([$key,$monday,$sunday]);$existing=$q->fetchAll();
 foreach($existing as $b){
  if(in_array($kind,['wellbeing','combined'],true)&&in_array($b['kind'],['wellbeing','combined'],true))throw new Exception('Weekly wellbeing hour already booked');
  if($date===$b['booking_date']){
   if(in_array($kind,['lunch','combined'],true)&&in_array($b['kind'],['lunch','combined'],true))throw new Exception('Lunch break already booked today');
   $otherStart=strtotime($date.' '.$b['start_time']);$otherEnd=$otherStart+(['lunch'=>30,'wellbeing'=>60,'combined'=>90][$b['kind']])*60;
   if($start<$otherEnd&&$end>$otherStart)throw new Exception('This time overlaps another booking');
  }
 }
 $q=$db->prepare('INSERT INTO bookings(session_key,booking_date,start_time,kind,user_id) VALUES (?,?,?,?,?)');$q->execute([$key,$date,$time,$kind,$uid]);$db->commit();$_SESSION['notice']='Session booked successfully.';
}elseif($action==='cancel'){
 $id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT);$q=$db->prepare("UPDATE bookings SET status='cancelled' WHERE id=? AND session_key=? AND status='booked'");$q->execute([$id,$key]);$_SESSION['notice']='Booking cancelled if eligible.';
}elseif($action==='complete'){
 $id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT);$q=$db->prepare("UPDATE bookings SET status='completed' WHERE id=? AND session_key=? AND status='booked' AND booking_date<=CURDATE()");$q->execute([$id,$key]);$_SESSION['notice']='Session marked completed if eligible.';
}elseif($action==='plan'){
 $date=$_POST['plan_date']??'';$note=substr(trim((string)($_POST['note']??'')),0,500);$activity=filter_var($_POST['activity_id']??null,FILTER_VALIDATE_INT)?:null;
 if(!valid_date($date)||$note==='')throw new Exception('Provide a valid date and note');
 if($activity){$q=$db->prepare('SELECT id FROM activities WHERE id=? AND active=1');$q->execute([$activity]);if(!$q->fetch())throw new Exception('Invalid activity');}
 $q=$db->prepare('INSERT INTO plans(session_key,activity_id,plan_date,note,user_id) VALUES (?,?,?,?,?)');$q->execute([$key,$activity,$date,$note,$uid]);$_SESSION['notice']='Diary plan saved.';
}elseif($action==='plan_complete'){
 $id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT);$q=$db->prepare('UPDATE plans SET completed=1 WHERE id=? AND session_key=?');$q->execute([$id,$key]);$_SESSION['notice']='Plan marked complete.';
}elseif($action==='plan_delete'){
 $id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT);$q=$db->prepare('DELETE FROM plans WHERE id=? AND session_key=?');$q->execute([$id,$key]);$_SESSION['notice']='Plan deleted.';
}else throw new Exception('Unknown action');
}catch(Throwable $e){if($db->inTransaction())$db->rollBack();$_SESSION['notice']='Could not save: '.$e->getMessage();}
finally{if($action==='book'){$db->query('SELECT RELEASE_LOCK('.$db->quote('mindease_'.hash('sha256',$key)).')');}}
redirect('#dashboard');
