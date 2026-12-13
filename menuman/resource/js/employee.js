$(document).ready(function(){    
    $("#employee_s_subdomain").on("change",function(){
        employee.view();
    });
    employee.view();
});