/* All filter changes are submitted to the server; pagination never filters just one page. */
document.addEventListener('DOMContentLoaded',()=>{
    const form=document.querySelector('[data-report-filters]');if(!form)return;
    let timer;
    form.addEventListener('change',event=>{if(event.target.matches('select,input[type="date"]')){clearTimeout(timer);form.requestSubmit();}});
    form.querySelector('input[type="search"]')?.addEventListener('input',()=>{clearTimeout(timer);timer=setTimeout(()=>form.requestSubmit(),500);});
    form.addEventListener('submit',()=>clearTimeout(timer));
});
