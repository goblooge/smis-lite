let newWorker;
if ("serviceWorker" in navigator) {
  window.addEventListener("load", function() {
    navigator.serviceWorker
      .register("/sw.js")
      .then(res => {
          console.log("service worker registered");
          res.addEventListener('updatefound', () => {
              // An updated service worker has appeared in reg.installing!
              newWorker = res.installing;
              newWorker.addEventListener('statechange', () => {
                console.log("New Working State Changed !!!");
                // Has service worker state changed?
                switch (newWorker.state) {
                  case 'installed':
                    if (navigator.serviceWorker.controller) {
                      console.log("Installed done...");
                      called_update();
                    }        
                    break;
                }
              });
            });

        }
      )
      .catch(err => console.log("service worker not registered", err));
  });
}


let refreshing;
// The event listener that is fired when the service worker updates
// Here we reload the page
navigator.serviceWorker.addEventListener('controllerchange', function () {
  if (refreshing) return;
  window.location.reload();
  refreshing = true;
});




// Example POST method implementation:
async function postData(url = '', datax) {
  // Default options are marked with *
  const response = await fetch(url, {
    method: 'POST', // *GET, POST, PUT, DELETE, etc.
    body: datax // body data type must match "Content-Type" header
  });
  return response.json(); // parses JSON response into native JavaScript objects
}

var topmenu = "";
var bodymenu = "";
function called_update(){
  console.log("Calling Updated");
  setTimeout(function(){
    smis_reload();
    //location.reload();
  },2000);
  //setWarning("System Updated...","System Been Updated !!!, Reloading Now");
  /*
  var datax = new FormData();
  datax.append("page", "page");
  datax.append("action", "pwa-update");
  datax.append("prototype_name", "");
  datax.append("prototype_slug", "");
  datax.append("prototype_name", "");

  postData('index.php', datax)
  .then(data => {
    topmenu = data.content.topmenu;
    bodymenu = data.content.bodymenu;
    showWarning(data.content.title,data.content.message);
    document.querySelector('#top-menu').innerHTML = topmenu;
    document.querySelector('.bgh-body').innerHTML = bodymenu;    
    setTimeout(function(){
      smis_reload();
      //location.reload();
    },2000);
  });*/
 
}