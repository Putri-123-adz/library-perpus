function toggleSidebar(){
    const sidebar = document.getElementById('sidebar');
    if(sidebar){ sidebar.classList.toggle('active'); }
}
function toggleDarkMode(){
    document.body.classList.toggle('dark-mode');
    localStorage.setItem('eperpus-dark', document.body.classList.contains('dark-mode') ? '1' : '0');
}
document.addEventListener('DOMContentLoaded', function(){
    if(localStorage.getItem('eperpus-dark') === '1'){
        document.body.classList.add('dark-mode');
    }
});
