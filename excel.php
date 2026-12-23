<?php  
 //excel.php  
header('Content-Type: application/vnd.ms-excel');
header('Content-disposition: attachment; filename='.rand().'.xls');  
//echo $_GET["data"]; 

echo "<html>";
echo "<meta http-equiv=\"Content-Type\" content=\"text/html; charset=Windows-1252\">";
echo "<body>";
echo $_GET["data"]; 
echo "</body>";
echo "</html>";


                
 ?> 