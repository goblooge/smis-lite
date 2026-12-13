window.addEventListener('online', handleConnection);
window.addEventListener('offline', handleConnection);
function handleConnection() {
  if (navigator.onLine) {
    isReachable(getServerUrl()).then(function(online) {
      if (online) {
        // handle online status
        on_online();
        console.log('online');
      } else {
        on_no_connectivity();
        console.log('no connectivity');
      }
    });
  } else {
    on_offline();
    console.log('offline');
  }
}

function isReachable(url) {
  /**
   * Note: fetch() still "succeeds" for 404s on subdirectories,
   * which is ok when only testing for domain reachability.
   *
   * Example:
   *   https://google.com/noexist does not throw
   *   https://noexist.com/noexist does throw
   */
  return fetch(url, { method: 'HEAD', mode: 'no-cors' })
    .then(function(resp) {
      return resp && (resp.ok || resp.type === 'opaque');
    })
    .catch(function(err) {
      console.warn('[conn test failure]:', err);
    });
}

function getServerUrl() {
  return window.location.origin;
}

function on_no_connectivity(){

}
function on_online(){

}

function on_offline(){
    
}