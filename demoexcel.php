

<?php
if(isset($_POST['create_excel']))
{


header("Content-type: application/vnd.ms-excel");
header("Content-Disposition: attachment;Filename=document_name.xls");
echo "<html>";
echo "<meta http-equiv=\"Content-Type\" content=\"text/html; charset=Windows-1252\">";
echo "<body>";
echo "";
echo "</body>";
echo "</html>";
}
?>



<!DOCTYPE html>
<html>
<head>
    <title></title>

    <script src=
"//ajax.googleapis.com/ajax/libs/jquery/2.2.4/jquery.min.js">
</script>
<script src=
"//cdn.rawgit.com/rainabba/jquery-table2excel/1.1.0/dist/jquery.table2excel.min.js">
</script>
    <script>
  
 function designexcel()
 {
    debugger;   
   var tbl=$("#product_list").html().replace(/\r?\n|\r/g, "");
   window.location = "excel.php?data=" + tbl;  
   }
 
function exportTableToExcel(tableID, filename = ''){
    var downloadLink;
    var dataType = 'application/vnd.ms-excel';
    var tableSelect = document.getElementById(tableID);
    //var tableHTML = tableSelect.outerHTML.replace(/ /g, '%20');
    var tableHTML =tableSelect.innerHTML.replace('"','\"');

    //var tableHTML = tableSelect.outerHTML.replace(/ /g, '%20');
    
    debugger;
    // Specify file name
    filename = filename?filename+'.xls':'excel_data.xls';
    
    // Create download link element
    downloadLink = document.createElement("a");
    
    document.body.appendChild(downloadLink);
    
    if(navigator.msSaveOrOpenBlob){
        var blob = new Blob(['\ufeff', tableHTML], {
            type: dataType
        });
        navigator.msSaveOrOpenBlob( blob, filename);
    }else{
        // Create a link to the file
        downloadLink.href = 'data:' + dataType + ', ' + tableHTML;
    
        // Setting the file name
        downloadLink.download = filename;
        
        //triggering the function
        downloadLink.click();
    }
}


  
</script>
</head>
<body>
    <form method="post" enctype= "multipart/form-data">
        <button onclick="designexcel();return false;">ok</button>
   <button onclick="exportTableToExcel('product_list', 'members-data')">Export Table Data To Excel File</button>
   <button name="create_excel" type="submit" id="create_excel" class="btn btn-success"><i class="fa fa-file-excel-o" aria-hidden="true"></i> Export To Excel </button> 

<div  id="product_list" name="product_list" >
    <table id="studtable">
        <tr><th colspan="4">Table Details</th></tr>
        <tr><td>101</td><td>Alex</td><td>15</td><td>Maldives</td></tr>
        <tr><td>102</td><td>Chris</td><td>14</td><td>Canada</td></tr>
        <tr><td>103</td><td>Jay</td><td>15</td><td>Toronto</td></tr>
    </table></div>

 </form>
</body>
</html>



  
