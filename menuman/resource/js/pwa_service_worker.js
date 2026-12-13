const pwaname = "kiosk-machine-PWA_VERSION";
const assets = [
  "/",
  "index.html",
  "index.js",
  "FILE_TO_ADD"
];

self.addEventListener("install", installEvent => {
  console.log("Installing....."+pwaname);
  installEvent.waitUntil(
    caches.open(pwaname).then(cache => {
      assets.forEach(ast => {
        console.log(ast);
        cache.add(ast);
      });
      //cache.addAll(assets);
    })
  );


  console.log("Check Removing Old Cache...."+pwaname);
  caches.keys().then(function(names) {
    for (let name of names){
      if(name!=pwaname){
        console.log("Removing....."+name+" by "+pwaname);
        caches.delete(name);
      }
    }
  });
});

self.addEventListener("fetch", fetchEvent => {
  console.log("Fetching....."+pwaname);
  fetchEvent.respondWith(
    caches.match(fetchEvent.request).then(res => {
      return res || fetch(fetchEvent.request);
    })
  );
});


self.addEventListener('message', function (event) {
  if (event.data.action === 'skipWaiting') {
    self.skipWaiting();
  }
});