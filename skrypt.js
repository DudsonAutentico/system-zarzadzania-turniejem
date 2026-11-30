document.addEventListener("DOMContentLoaded", function() {
  // 1. Obsługa dynamicznego pola nazwy drużyny w formularzu zgłoszeniowym (index.php)
  const radioGry = document.querySelectorAll('input[name="gra"]');
  const inputDruzyna = document.getElementById('nazwa_druzyny');

  if (radioGry.length > 0 && inputDruzyna) {
    radioGry.forEach(radio => {
      radio.addEventListener('change', function() {
        // Jeśli gra zawiera (1v1), zablokuj pole drużyny i wpisz "Nie dotyczy"
        if (this.value.includes('(1v1)')) {
          inputDruzyna.value = 'Nie dotyczy';
          inputDruzyna.disabled = true;
          inputDruzyna.style.opacity = '0.5';
          inputDruzyna.style.cursor = 'not-allowed';
        } else {
          inputDruzyna.disabled = false;
          inputDruzyna.style.opacity = '1';
          inputDruzyna.style.cursor = 'text';
          if (inputDruzyna.value === 'Nie dotyczy' || inputDruzyna.value === 'nie dotyczy') {
            inputDruzyna.value = '';
          }
        }
      });
    });
  }

  // 2. Obsługa automatycznego chowania komunikatu o sukcesie/błędzie po 5 sekundach
  const komunikat = document.getElementById('komunikat');
  if (komunikat) {
    setTimeout(() => {
      komunikat.style.display = 'none';
    }, 5000);
  }

  // 3. AUTOMATYCZNA INICJALIZACIJA WSZYSTKICH PÓL HASŁA NA STRONIE
  // Szuka wszystkich kontenerów haseł i automatycznie podpina pod nie funkcję przełączania
  const kontenerHaseł = document.querySelectorAll('.password-container');
  kontenerHaseł.forEach(kontener => {
    const input = kontener.querySelector('input[type="password"], input[type="text"]');
    const icon = kontener.querySelector('svg');
    
    if (input && icon) {
      // Jeśli elementy nie mają ID, nadajemy im tymczasowe, unikalne do obsługi
      if (!input.id) input.id = 'pwd_' + Math.random().toString(36).substr(2, 9);
      if (!icon.id) icon.id = 'icon_' + Math.random().toString(36).substr(2, 9);
      
      setupPasswordToggle(input.id, icon.id);
    }
  });
});

// Globalna obsługa kliknięcia w przycisk eksportu PDF (działa również dla elementów wczytanych przez AJAX)
document.addEventListener("click", function(event) {
    if (event.target && event.target.classList.contains('btn-eksport-pdf')) {
        eksportujDoPdfZNazwa();
    }
});

function eksportujDoPdfZNazwa() {
    // 1. Pobieramy aktualną datę i godzinę w formacie DD-MM-YYYY_HH-MM-SS
    const now = new Date();
    const dd = String(now.getDate()).padStart(2, '0');
    const mm = String(now.getMonth() + 1).padStart(2, '0');
    const yyyy = now.getFullYear();
    const hh = String(now.getHours()).padStart(2, '0');
    const min = String(now.getMinutes()).padStart(2, '0');
    const ss = String(now.getSeconds()).padStart(2, '0');
    
    const dataCzasStr = `${dd}-${mm}-${yyyy}_${hh}-${min}-${ss}`;

    // 2. Zbieramy aktywne filtry (jeśli istnieją w DOM)
    let filtryOpis = "pelna-lista";
    const elementyFiltrow = document.querySelectorAll('.print-filters-list li');
    
    if (elementyFiltrow && elementyFiltrow.length > 0) {
        let tabFiltrow = [];
        elementyFiltrow.forEach(li => {
            let tekst = li.textContent.trim()
                .toLowerCase()
                .replace(/[:]/g, '')
                .replace(/\s+/g, '-');
            tabFiltrow.push(tekst);
        });
        filtryOpis = tabFiltrow.join('_');
    }

    // 3. Budujemy ostateczną nazwę (tytuł dokumentu)
    const staraNazwa = document.title;
    document.title = `${dataCzasStr}_${filtryOpis}`;

    // 4. Wywołujemy okno drukowania (zapisu do PDF)
    window.print();

    // 5. Przywracamy oryginalny tytuł strony po krótkiej chwili
    setTimeout(() => {
        document.title = staraNazwa;
    }, 1000);
}

// Uniwersalna funkcja obsługująca pokazywanie/ukrywanie hasła i zmianę ikony SVG
function setupPasswordToggle(inputId, iconId) {
  const input = document.getElementById(inputId);
  const icon = document.getElementById(iconId);
  if (!input || !icon) return;

  // Ikona przekreślonego oka (gdy hasło jest zakropkowane)
  const iconClosed = `
    <metadata>
    <rdf:RDF xmlns:rdf="http://w3.org"
             xmlns:dc="http://purl.org">
      <rdf:Description>
        <dc:creator>Dazzle UI</dc:creator>
        <dc:rights>CC Attribution License</dc:rights>
      </rdf:Description>
    </rdf:RDF>
  </metadata><path d="M2.99902 3L20.999 21M9.8433 9.91364C9.32066 10.4536 8.99902 11.1892 8.99902 12C8.99902 13.6569 10.3422 15 11.999 15C12.8215 15 13.5667 14.669 14.1086 14.133M6.49902 6.64715C4.59972 7.90034 3.15305 9.78394 2.45703 12C3.73128 16.0571 7.52159 19 11.9992 19C13.9881 19 15.8414 18.4194 17.3988 17.4184M10.999 5.04939C11.328 5.01673 11.6617 5 11.9992 5C16.4769 5 20.2672 7.94291 21.5414 12C21.2607 12.894 20.8577 13.7338 20.3522 14.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
  `;

  // Ikona otwartego oka (gdy litery są odkryte)
  const iconOpen = `
    <metadata>
    <rdf:RDF xmlns:rdf="http://w3.org"
             xmlns:dc="http://purl.org">
      <rdf:Description>
        <dc:creator>Dazzle UI</dc:creator>
        <dc:rights>CC Attribution License</dc:rights>
      </rdf:Description>
    </rdf:RDF>
  </metadata><path d="M15.0007 12C15.0007 13.6569 13.6576 15 12.0007 15C10.3439 15 9.00073 13.6569 9.00073 12C9.00073 10.3431 10.3439 9 12.0007 9C13.6576 9 15.0007 10.3431 15.0007 12Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
    <path d="M12.0012 5C7.52354 5 3.73326 7.94288 2.45898 12C3.73324 16.0571 7.52354 19 12.0012 19C16.4788 19 20.2691 16.0571 21.5434 12C20.2691 7.94291 16.4788 5 12.0012 5Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
  `;

  icon.addEventListener('click', function() {
    if (input.type === "password") {
      input.type = "text";
      icon.innerHTML = iconOpen;
    } else {
      input.type = "password";
      icon.innerHTML = iconClosed;
    }
  });
}