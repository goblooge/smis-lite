/* CHECKING FORMAT */
function is_alphanumeric(v){ return /^[a-zA-Z0-9 .,\/]*$/.test(v); }
function is_folder_name(v){ return /^[a-zA-Z0-9._]*$/.test(v); }
function is_match(a,b){ return a==b; }
function is_date(v){ return /(\d{4})[-\/](\d{2})[-\/](\d{2})/.test(v) && v.length<=10; }
function is_alpha(v){ return /^[a-zA-Z .,\/]*$/.test(v); }
function is_numeric(v){ return /^[0-9]*$/.test(v); }
function is_numeric_hyphen(v){ return /^[0-9-]*$/.test(v) && !/^[-]*$/.test(v); }

function getFormattedDate(v){
    var m=['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','Nopember','Desember'];
    return v.replace(/(.*?)\-(.*?)\-(.*?)$/,(_,y,mo,d)=>d+" "+m[mo-1]+" "+y);
}
function getFormattedTime(v){ return getFormattedDate(v.substr(0,10))+" "+v.substr(11); }
function getAge(b){
    var n=new Date(),y=n.getFullYear()-b.getFullYear(),m=n.getMonth()-b.getMonth(),d=n.getDate()-b.getDate();
    if(d<0){ m--; d+=new Date(n.getFullYear(),n.getMonth(),0).getDate(); }
    if(m<0){ y--; m+=12; }
    return y+" Tahun "+m+" Bulan "+d+" Hari";
}
function calcDateDiff(d1,d2){
    var days=Math.floor((d1-d2)/(86400000));
    return Math.floor(days/365)+" Tahun "+Math.floor(days/31)%12+" Bulan "+days%31+" Hari";
}
/* END */
