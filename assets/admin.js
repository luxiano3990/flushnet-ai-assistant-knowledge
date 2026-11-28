document.addEventListener('DOMContentLoaded',function(){
  var radios=document.querySelectorAll('input[name="flushnet_ai_settings[type]"]');
  var box=document.querySelector('.flushnet-custom');
  function refresh(){if(!box)return;var choice=document.querySelector('input[name="flushnet_ai_settings[type]"]:checked');box.hidden=!!choice&&choice.value!=='custom';}
  radios.forEach(function(el){el.addEventListener('change',refresh);});refresh();
});
