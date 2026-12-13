var _sgps={cur_loc:{lat:-6.175258,lng:106.826808},loaded:false,script_loading:false,current_table:null,marker:null,map:null,zoom_area:20,click_enabled:true,directionsRenderer:null};
var G_APIKEY="AIzaSyDVUl5iuUbxug0Wgq1KGt5cdhFtL5ufOC0";
function _sgps_initGoogle(){_sgps.loaded=true;}

_sgps_initMap=function(){
    var w=$("#smis-map-chooser").width();
    $("#map-modal-viewer").css("width",(w-30)+"px");
    var el=document.getElementById("map-modal-viewer"),g=new google.maps.Geocoder;
    _sgps.map=new google.maps.Map(el,{center:_sgps.cur_loc,zoom:_sgps.zoom_area});
    _sgps.initMarker();
    $("#smis-map-chooser").smodal("show");

    google.maps.event.addListener(_sgps.map,"click",function(a){
        if(!_sgps.click_enabled)return;
        if(_sgps.marker){_sgps.marker.setMap(null);_sgps.marker=null;}
        _sgps.marker=new google.maps.Marker({position:a.latLng,map:_sgps.map});
        $("#smis-map-longitude").val(a.latLng.lng);
        $("#smis-map-latitude").val(a.latLng.lat);
        g.geocode({location:a.latLng},function(r,s){
            $("#smis-map-address").val(s==="OK"&&r[1]?r[1].formatted_address:"");
        });
    });

    var i=document.getElementById("smis-map-search"),sb=new google.maps.places.SearchBox(i);
    //_sgps.map.controls[google.maps.ControlPosition.BOTTOM_LEFT].push(i);
    _sgps.map.addListener("bounds_changed",function(){sb.setBounds(_sgps.map.getBounds());});

    _sgps.updateAddressFromLatLng=function(l){
        g.geocode({location:l},function(r,s){
            if(s!=="OK"||!r[0]){ $("#smis-map-address").val(""); return; }
            var c=r[0].address_components,p="",ci="",co="",st="",sn="";
            c.forEach(function(v){
                if(v.types.includes("postal_code"))p=v.long_name;
                if(v.types.includes("locality"))ci=v.long_name;
                if(v.types.includes("route"))st=v.long_name;
                if(v.types.includes("street_number"))sn=v.long_name;
                if(v.types.includes("country"))co=v.long_name;
            });
            var a="";
            if(st)a=st+(sn?" "+sn:"");
            if(ci)a+=(a?", ":"")+(p?p+" "+ci:ci);
            if(co)a+=(a?", ":"")+co;
            $("#smis-map-address").val(a||r[0].formatted_address);
        });
    };

    sb.addListener("places_changed",function(){
        var p=sb.getPlaces(); if(!p.length||!p[0].geometry)return;
        var l=p[0].geometry.location;
        _sgps.map.setCenter(l);
        if(_sgps.marker)_sgps.marker.setMap(null);
        _sgps.marker=new google.maps.Marker({position:l,map:_sgps.map,draggable:true});
        $("#smis-map-latitude").val(l.lat());
        $("#smis-map-longitude").val(l.lng());
        _sgps.updateAddressFromLatLng(l);
    });
};

_sgps.initMarker=function(){
    if(_sgps.marker)_sgps.marker.setMap(null);
    _sgps.marker=new google.maps.Marker({position:_sgps.cur_loc,map:_sgps.map});
};

_sgps.setClickMarkerEnabled=function(e){_sgps.click_enabled=e};
_sgps.setPosition=function(a,b,c){_sgps.cur_loc={lat:a,lng:b};$("#smis-map-address").val(c)};
_sgps.setZoom=function(z){_sgps.zoom_area=z};

_sgps.show=function(t,la,lo,el){
    _sgps.current_table=t;_sgps.setPosition(la,lo,"");t.preInitMap(el);
    if(_sgps.directionsRenderer){
        _sgps.directionsRenderer.setDirections({routes:[]});
        _sgps.directionsRenderer.setMap(null);
        _sgps.directionsRenderer=null;
    }
    if(!(typeof google==="object"&&typeof google.maps==="object")){
        if(_sgps.script_loading)return;
        _sgps.script_loading=true;
        $.getScript("https://maps.googleapis.com/maps/api/js?v=3.exp&libraries=places&callback=_sgps_initMap&&key="+G_APIKEY)
        .done(function(){_sgps.loaded=true;_sgps.script_loading=false;})
        .fail(function(){_sgps.script_loading=false;showWarning("Connection Problem...","Failed Load Map Caused By Network Problem")});
        return;
    }

    if(!_sgps.map){
        _sgps_initMap();
    }else{
        _sgps.initMarker();$("#smis-map-chooser").smodal("show");
    }

    setTimeout(function(){
        if(_sgps.map){
            _sgps.map.setZoom(_sgps.zoom_area);
        }
    },300);
};

_sgps.initgoogle=function(){
    if(typeof google==="object"&&typeof google.maps==="object"){
        _sgps.loaded=true;
        return;
    }
    if(_sgps.script_loading)return;
    _sgps.script_loading=true;
    $.getScript("https://maps.googleapis.com/maps/api/js?v=3.exp&libraries=places&callback=_sgps_initGoogle&&key="+G_APIKEY)
    .done(function(){_sgps.loaded=true;_sgps.script_loading=false;})
    .fail(function(){_sgps.script_loading=false;showWarning("Connection Problem...","Failed Load Map Caused By Network Problem")});
};

_sgps.route_direction=function(a,b,c,d,cb,retryCount){
    retryCount = retryCount || 0;
    if(!(typeof google==="object"&&typeof google.maps==="object")){
        if(!_sgps.script_loading && !_sgps.loaded){
            _sgps.initgoogle();
        }
        if(retryCount >= 20){
            console.error("Google Maps failed to initialize for route_direction");
            return;
        }
        setTimeout(function(){
            _sgps.route_direction(a,b,c,d,cb,retryCount+1);
        },250);
        return;
    }
    if(_sgps.directionsRenderer){
        _sgps.directionsRenderer.setDirections({routes:[]});
        if(_sgps.map){
            _sgps.directionsRenderer.setMap(null);
        }
        _sgps.directionsRenderer=null;
    }
    var ds=new google.maps.DirectionsService();
    if(_sgps.map){
        _sgps.directionsRenderer=new google.maps.DirectionsRenderer();
        _sgps.directionsRenderer.setMap(_sgps.map);
    }
    ds.route({origin:{lat:a,lng:b},destination:{lat:c,lng:d},travelMode:"DRIVING"},function(r,s){
        if(s!=="OK")return alert("Directions request failed due to "+s);
        if(_sgps.directionsRenderer){
            _sgps.directionsRenderer.setDirections(r);
        }
        var l=r.routes[0].legs[0];
        if(!l)return alert("Directions request failed");
          // Prefer Google's stable meter value, but keep legacy text responses working.
          cb(typeof l.distance.value === "number" ? l.distance.value : l.distance.text);
    });
};
_sgps.route_multi_stop=function(elementId,points,retryCount){
    retryCount = retryCount || 0;
    points = points || [];
    if(points.length === 0){
        return;
    }
    if(!(typeof google==="object"&&typeof google.maps==="object")){
        if(!_sgps.script_loading && !_sgps.loaded){
            _sgps.initgoogle();
        }
        if(retryCount >= 20){
            console.error("Google Maps failed to initialize for route_multi_stop");
            return;
        }
        setTimeout(function(){
            _sgps.route_multi_stop(elementId, points, retryCount+1);
        },250);
        return;
    }

    var el = document.getElementById(elementId);
    if(!el){
        return;
    }

    var center = {lat:Number(points[0].lat), lng:Number(points[0].lng)};
    var map = new google.maps.Map(el,{center:center,zoom:8});
    var renderer = new google.maps.DirectionsRenderer({map:map});

    if(points.length === 1){
        new google.maps.Marker({position:center,map:map,label:"1"});
        return;
    }

    var waypoints = [];
    for(var i=1;i<points.length-1;i++){
        waypoints.push({
            location:{lat:Number(points[i].lat),lng:Number(points[i].lng)},
            stopover:true
        });
    }

    var ds = new google.maps.DirectionsService();
    ds.route({
        origin:{lat:Number(points[0].lat),lng:Number(points[0].lng)},
        destination:{lat:Number(points[points.length-1].lat),lng:Number(points[points.length-1].lng)},
        waypoints:waypoints,
        optimizeWaypoints:false,
        travelMode:"DRIVING"
    },function(r,s){
        if(s !== "OK"){
            for(var i=0;i<points.length;i++){
                new google.maps.Marker({
                    position:{lat:Number(points[i].lat),lng:Number(points[i].lng)},
                    map:map,
                    label:String(i+1)
                });
            }
            return;
        }
        renderer.setDirections(r);
    });
};
_sgps.setTitle=function(t){$("#smis-map-chooser .modal-header h3").html(t)};
_sgps.setPlaceHolder=function(t){$("#smis-map-search").attr("placeholder",t)};

_sgps.pin_it=function(){
    var d={address:$("#smis-map-address").val(),longitude:$("#smis-map-longitude").val(),latitude:$("#smis-map-latitude").val()};
    if(_sgps.marker){_sgps.marker.setMap(null);_sgps.marker=null;}
    _sgps.current_table.selected(d);
    $("#smis-map-chooser").smodal("hide");
};

_sgps.haversine=function(a,b,c,d,m){
    var R=6371,dl=(c-a)*Math.PI/180,do2=(d-b)*Math.PI/180;
    var x=Math.sin(dl/2)**2+Math.cos(a*Math.PI/180)*Math.cos(c*Math.PI/180)*Math.sin(do2/2)**2;
    var r=R*(2*Math.atan2(Math.sqrt(x),Math.sqrt(1-x)));
    return m?r/1.60934:r;
};

_sgps.find_it=function(){
    var iw=new google.maps.InfoWindow(),g=new google.maps.Geocoder;
    if(!navigator.geolocation)return handleLocationError(false,iw,_sgps.map.getCenter());
    navigator.geolocation.getCurrentPosition(function(p){
        var o={lat:p.coords.latitude,lng:p.coords.longitude},l=new google.maps.LatLng(o);
        _sgps.map.setCenter(o);
        _sgps.marker=new google.maps.Marker({position:l,map:_sgps.map});
        $("#smis-map-longitude").val(o.lng);
        $("#smis-map-latitude").val(o.lat);
        g.geocode({location:l},function(r,s){
            $("#smis-map-address").val(s==="OK"&&r[1]?r[1].formatted_address:"");
        });
    },function(){handleLocationError(true,iw,_sgps.map.getCenter())});
};

_sgps.findAddress=function(a,cb){
    a=a.replace(/(\r\n|\n|\r)/gm,"");
    $.post("https://maps.googleapis.com/maps/api/geocode/json?address="+encodeURI(a)+"&key="+G_APIKEY,{},function(r){
        cb(r.results.length?r.results[0].geometry.location:null);
    });
};


function handleLocationError(h,iw,p){
    iw.setPosition(p);
    iw.setContent(h?"Error: The Geolocation service failed.":"Error: Your browser doesn't support geolocation.");
    iw.open(_sgps.map);
}
