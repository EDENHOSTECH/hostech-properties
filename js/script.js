const navigationButton = document.querySelector('#navigationButton');
const navigation = document.querySelector('#navigation');

navigationButton.addEventListener('click', function() {
    navigation.classList.toggle('active');

    const isOpen = navigation.classList.contains('active');

    navigationButton.setAttribute('aria-expanded', String(isOpen));

    navigationButton.setAttribute('aria-label', isOpen ? 'Close navigation menu' : 'Open navigation menu');
});

// Escape to close button
document.addEventListener('keydown', function(event){
    if(event.key === "Escape" && navigation.classList.contains('active')){
        navigation.classList.remove('active');

        navigationButton.setAttribute('aria-expanded', 'false');
        navigationButton.setAttribute('aria-label', 'Open navigation menu');

        navigationButton.focus();
    }
});

// Active Click
const currentPage = window.location.pathname.split('/').pop() || 'index.html';

document.querySelectorAll('.navlink').forEach(link =>{
    const linkpage = new URL(link.href).pathname.split('/').pop();

    link.classList.toggle('active', linkpage === currentPage);
});

