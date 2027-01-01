<?php // usage: wp eval-file parity.php -> JSON of PHP results for a spread of decks
$out=array();$r=tread_rates();foreach(array(8,9,13,16,21,27,32)as$w)foreach(array(6,7,11,16,20)as$d)foreach(array(6,8,22,24,38,60)as$h)foreach(array('treated','cedar','composite')as$m)foreach(array('along','out','diagonal')as$b){$k=array('width'=>$w,'depth'=>$d,'height'=>$h,'material'=>$m,'boards'=>$b);$out[]=array('deck'=>$k,'e'=>tread_estimate($k,$r),'svg'=>tread_plan_svg($k,'c','x'));}
echo json_encode(array('rates'=>$r,'all'=>$out));
