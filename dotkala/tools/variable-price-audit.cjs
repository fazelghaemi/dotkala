const {execFileSync}=require('child_process');const fs=require('fs');
const fixtureCommand=mode=>execFileSync('C:/xampp/php/php.exe',[__dirname+'/variable-product-fixtures.php',mode],{encoding:'utf8'});
const report={};let created=false;
try{
 const fixture=JSON.parse(fixtureCommand('create'));created=true;
 report.output=execFileSync('C:/xampp/php/php.exe',[__dirname+'/variable-price-regression.php',String(fixture.variable)],{encoding:'utf8'});
 report.passed=true;
}catch(e){report.passed=false;report.error=e.stdout?.toString()||e.message;process.exitCode=1;}
finally{
 if(created)report.cleanup=fixtureCommand('cleanup');
 fs.writeFileSync(__dirname+'/variable-price-results.json',JSON.stringify(report,null,2));console.log(JSON.stringify(report,null,2));
}
