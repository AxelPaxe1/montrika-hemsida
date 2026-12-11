<?php
// manual.php – Montrikas manual för kunderna, i två delar:
//   Del 1 Sätt upp Montrika: stegen i ordning, alltid utfällda ($SETUP).
//   Del 2 Använda Montrika: frågor och svar grupperade efter var man är ($USE), som fälls ut.
// Bara för inloggade (samma inloggning som konto.php). ?lang=en ger engelska.
// Texten beskriver programmet som det ser ut nu: ändra här när Montrika ändras (knappnamn, steg, gränser).
// Steg: [rubrik sv, rubrik en, text sv, text en]. Fråga: [fråga sv, fråga en, svar sv, svar en]. Texterna är HTML.

require __DIR__ . '/inc/bas.php';

$EN = (isset($_GET['lang']) && $_GET['lang'] === 'en');
$L = $EN ? 1 : 0;

start_session();
if (empty($_SESSION['account_id'])) {
    redirect('konto.php' . ($EN ? '?lang=en' : ''));
}

// ---------------------------------------------------------------------------
// Del 1: Sätt upp Montrika (görs en gång, i den här ordningen)
// ---------------------------------------------------------------------------
$SETUP = [
  ['Det här behöver ni', 'What you need',
   '<ul><li>En Windows-dator (10 eller 11) som är på medan ni arbetar. Den blir <b>servern</b>: där sparas all data.</li>'
   . '<li>Datorer på arbetsplatsen (laptops) och mobiler, i samma nätverk som servern.</li>'
   . '<li>Etikettskrivare, bara om ni vill skriva ut etiketter.</li></ul>'
   . '<p>Montrika körs helt i ert eget nätverk. Ingen data skickas till oss eller till någon annan.</p>',
   '<ul><li>A Windows computer (10 or 11) that is on while you work. It becomes the <b>server</b>: all data is stored there.</li>'
   . '<li>Computers at the workplace (laptops) and phones, on the same network as the server.</li>'
   . '<li>Label printers, only if you want to print labels.</li></ul>'
   . '<p>Montrika runs entirely in your own network. No data is sent to us or to anyone else.</p>'],

  ['Installera servern (först)', 'Install the server (first)',
   '<p>Gör det här på <b>datorn som ska vara server</b>, och gör det <b>först</b>, före laptoparna. Servern ska alltid vara påslagen, inloggad i Windows och kopplad till företagets nätverk. All data sparas på den.</p>'
   . '<ol><li>Ladda ned Montrika under Mitt konto på den datorn.</li>'
   . '<li>Edge varnar för filen, eftersom den inte är signerad än. Öppna nedladdningarna med <b>Ctrl+J</b>, klicka på <b>…</b> vid filen och välj <b>Behåll</b>, sedan <b>Visa mer</b> och <b>Behåll ändå</b>.</li>'
   . '<li>Kör filen. Visar Windows "Windows har skyddat datorn": tryck på <b>Kör ändå</b> (syns knappen inte, tryck först på <b>Mer information</b>).</li>'
   . '<li>På sidan <b>Vilken dator är det här?</b>: välj <b>Servern: all data sparas här</b>.</li>'
   . '<li>Frågar Windows brandvägg om Montrika får använda nätverket: välj <b>Tillåt</b> för privata nätverk eller domännätverk. Annars når laptoparna och mobilerna inte servern.</li></ol>'
   . '<p>Servern startar när någon loggar in i Windows på datorn. Stängs datorn av eller loggas ut når ingen Montrika. Går filen inte att köra alls stoppar troligen er IT program som inte är signerade: be dem om hjälp.</p>',
   '<p>Do this on <b>the computer that will be the server</b>, and do it <b>first</b>, before the laptops. The server must always be on, signed in to Windows and connected to the company network. All data is stored on it.</p>'
   . '<ol><li>Download Montrika under My account on that computer.</li>'
   . '<li>Edge warns about the file, because it is not signed yet. Open the downloads with <b>Ctrl+J</b>, click <b>…</b> next to the file and choose <b>Keep</b>, then <b>Show more</b> and <b>Keep anyway</b>.</li>'
   . '<li>Run the file. If Windows shows "Windows protected your PC": click <b>Run anyway</b> (if the button is not there, click <b>More info</b> first).</li>'
   . '<li>On the page <b>Which computer is this?</b>: choose <b>The server: all data is stored here</b>.</li>'
   . '<li>If Windows Firewall asks whether Montrika may use the network: choose <b>Allow</b> for private or domain networks. Otherwise the laptops and phones cannot reach the server.</li></ol>'
   . '<p>The server starts when someone signs in to Windows on the computer. If the computer is turned off or signed out, nobody can reach Montrika. If the file cannot be run at all, your IT department probably blocks unsigned programs: ask them for help.</p>'],

  ['Skapa ditt adminkonto', 'Create your admin account',
   '<p>Öppna Montrika på servern. Första gången visas <b>Skapa adminkonto</b>: skriv ditt namn, din mejladress och ett lösenord på minst 10 tecken. Du kommer direkt till admin.</p>'
   . '<p>Det första adminkontot går bara att skapa på servern, och bara en gång.</p>',
   '<p>Open Montrika on the server. The first time, <b>Create admin account</b> is shown: enter your name, your email address and a password of at least 10 characters. You go straight to admin.</p>'
   . '<p>The first admin account can only be created on the server, and only once.</p>'],

  ['Sätt företagets namn och lösenord', 'Set the company name and password',
   '<p>Välj <b>Företagets lösenord</b> överst i admin. Skriv företagets namn och ett lösenord. Laptoparna på arbetsplatsen loggar in med <b>Företag</b> och det lösenordet, och namnet visas överst på dem.</p>'
   . '<p>Namnet måste vara detsamma som i er licens, när ni köper en.</p>',
   '<p>Choose <b>Company password</b> at the top of admin. Enter the company name and a password. The laptops at the workplace log in with <b>Company</b> and that password, and the name is shown at the top.</p>'
   . '<p>The name must match your licence, when you buy one.</p>'],

  ['Skapa konton åt de anställda', 'Create accounts for the employees',
   '<p>Gå till <b>IT</b> i admin och välj <b>Nytt konto</b>. Fyll i mejladress, namn, roll och ett lösenord på minst 10 tecken, och ge personen lösenordet.</p>'
   . '<ul><li><b>Anställd</b>: loggar in i Montrika Go på mobilen och markerar sitt arbete.</li>'
   . '<li><b>Arbetsledare</b> och <b>Admin</b>: kan också logga in i admin och ändra allt.</li></ul>',
   '<p>Go to <b>IT</b> in admin and choose <b>New account</b>. Enter email address, name, role and a password of at least 10 characters, and give the person the password.</p>'
   . '<ul><li><b>Employee</b>: logs in to Montrika Go on the phone and marks their work.</li>'
   . '<li><b>Supervisor</b> and <b>Admin</b>: can also log in to admin and change everything.</li></ul>'],

  ['Lägg upp projekten och arbetsuppgifterna', 'Add the projects and work tasks',
   '<ol><li>Välj <b>Ny mall</b> och ge den ett namn. En mall är det som är lika i alla projekt av samma sort.</li>'
   . '<li>Öppna mallen och lägg till mappar med <b>Ny mapp</b>, och arbetsuppgifter i mapparna med <b>Ny arbetsuppgift</b>. Enter sparar och öppnar nästa rad, så du kan skriva många i rad.</li>'
   . '<li>Dubbelklicka på en arbetsuppgift för att skriva instruktioner, koppla ritningar och lägga in etiketter.</li>'
   . '<li>Lägg in ritningarna: välj <b>Ritningspärm</b> och lägg in PDF-filen.</li>'
   . '<li>Skapa projekten: <b>Nytt projekt</b> och <b>Utgå från mall</b>. Allt i mallen följer med.</li></ol>'
   . '<p>Ändrar du mallen senare ändras alla projekt som skapats från den. Se Del 2 för detaljerna.</p>',
   '<ol><li>Choose <b>New template</b> and give it a name. A template is what is the same in all projects of the same kind.</li>'
   . '<li>Open the template and add folders with <b>New folder</b>, and work tasks in the folders with <b>New work task</b>. Enter saves and opens the next row, so you can type many in a row.</li>'
   . '<li>Double-click a work task to write instructions, link drawings and add labels.</li>'
   . '<li>Add the drawings: choose <b>Drawing binder</b> and add the PDF file.</li>'
   . '<li>Create the projects: <b>New project</b> and <b>Start from template</b>. Everything in the template comes along.</li></ol>'
   . '<p>If you change the template later, all projects created from it change. See Part 2 for the details.</p>'],

  ['Installera laptoparna på arbetsplatsen', 'Install the laptops at the workplace',
   '<ol><li>Servern ska vara installerad och igång (steg 2).</li>'
   . '<li>Ta reda på serverns adress: öppna Montrika på servern och välj <b>Anslut Montrika Go</b>. Under QR-koden står <b>Adress för laptoparna</b>, till exempel <code>http://192.168.1.50:8000</code>.</li>'
   . '<li>Ladda ned och kör installationsfilen på laptopen (samma varningar från Windows som i steg 2).</li>'
   . '<li>På sidan <b>Vilken dator är det här?</b>: välj <b>Laptop på arbetsplatsen</b>. Skriv serverns adress på nästa sida.</li>'
   . '<li>Montrika startar och ansluter till servern. Logga in med <b>Företag</b> och företagets lösenord.</li>'
   . '<li>Ska laptopen skriva ut etiketter: anslut skrivaren med USB och installera Windows-drivrutinen. Fliken <b>Skrivare</b> visar om Montrika hittar den.</li></ol>'
   . '<p>Har servern fått en ny adress? Kör installationsfilen igen på laptopen och skriv den nya adressen.</p>'
   . '<p>Valde du fel i installationen? Ingen fara: kör installationsfilen igen och välj rätt. Ingen data tas bort. Hittar en laptop ingen server kan du också trycka på <b>Gör den här datorn till servern</b> eller rätta adressen direkt i Montrika.</p>',
   '<ol><li>The server must be installed and running (step 2).</li>'
   . '<li>Find the server address: open Montrika on the server and choose <b>Connect Montrika Go</b>. Below the QR code is the <b>Address for the laptops</b>, for example <code>http://192.168.1.50:8000</code>.</li>'
   . '<li>Download and run the installer on the laptop (the same Windows warnings as in step 2).</li>'
   . '<li>On the page <b>Which computer is this?</b>: choose <b>Laptop at the workplace</b>. Enter the server address on the next page.</li>'
   . '<li>Montrika starts and connects to the server. Log in with <b>Company</b> and the company password.</li>'
   . '<li>If the laptop will print labels: connect the printer with USB and install the Windows driver. The <b>Printers</b> tab shows whether Montrika finds it.</li></ol>'
   . '<p>Has the server got a new address? Run the installer again on the laptop and enter the new address.</p>'
   . '<p>Chose wrong in the installer? No problem: run the installer again and choose correctly. No data is deleted. If a laptop finds no server, you can also press <b>Make this computer the server</b> or correct the address directly in Montrika.</p>'],

  ['Anslut mobilerna', 'Connect the phones',
   '<ol><li>Välj <b>Anslut Montrika Go</b> i admin eller på en laptop. En QR-kod visas.</li>'
   . '<li>Skanna koden med mobilens kamera. Mobilen måste vara i samma nätverk som servern.</li>'
   . '<li>Logga in med mejladressen och lösenordet från steg 5.</li>'
   . '<li>Lägg till sidan på hemskärmen (i webbläsarens meny), så öppnas den som en app.</li></ol>'
   . '<p>Når mobilen inte servern, fråga er IT om mobilerna får nå datorer i nätverket.</p>',
   '<ol><li>Choose <b>Connect Montrika Go</b> in admin or on a laptop. A QR code is shown.</li>'
   . '<li>Scan the code with the phone\'s camera. The phone must be on the same network as the server.</li>'
   . '<li>Log in with the email address and password from step 5.</li>'
   . '<li>Add the page to the home screen (in the browser menu), so it opens like an app.</li></ol>'
   . '<p>If the phone cannot reach the server, ask your IT department whether phones may reach computers in the network.</p>'],

  ['Välj en andra plats för backupen', 'Choose a second location for the backup',
   '<p>Servern tar en backup varje timme. Gå till <b>IT</b> i admin och välj en andra plats, till exempel en nätverksmapp, så att backupen finns kvar om servern går sönder. IT-sidan visar rött om något är fel.</p>',
   '<p>The server takes a backup every hour. Go to <b>IT</b> in admin and choose a second location, for example a network folder, so the backup survives if the server breaks. The IT page shows red if something is wrong.</p>'],
];

// ---------------------------------------------------------------------------
// Del 2: Använda Montrika (frågor och svar)
// ---------------------------------------------------------------------------
$USE = [
  ['I admin', 'In admin', [
    ['Hur hittar jag runt i admin?', 'How do I find my way around admin?',
     '<p>Admin fungerar som utforskaren i Windows: projekt och mallar, sedan mappar, sedan arbetsuppgifter. Dubbelklicka för att öppna, ← eller Backspace för att gå upp, högerklicka för <b>Egenskaper</b>, <b>Byt namn</b>, <b>Kopiera</b>, <b>Klistra in</b> och <b>Ta bort</b>. Varje projekt, mapp och uppgift visar hur långt arbetet har kommit.</p>',
     '<p>Admin works like File Explorer in Windows: projects and templates, then folders, then work tasks. Double-click to open, ← or Backspace to go up, right-click for <b>Properties</b>, <b>Change name</b>, <b>Copy</b>, <b>Paste</b> and <b>Delete</b>. Each project, folder and task shows how far the work has come.</p>'],
    ['Var ser jag vem som gjort vad?', 'Where do I see who did what?',
     '<p>Välj <b>Logg</b> överst i admin. Där syns allt arbete dag för dag, med tid, namn och status. Loggen finns bara i admin, inte på laptopen.</p>',
     '<p>Choose <b>Log</b> at the top of admin. It shows all work day by day, with time, name and status. The log is only in admin, not on the laptop.</p>'],
    ['Hur fungerar mallar?', 'How do templates work?',
     '<p>Ändrar du mallen ändras alla projekt som skapats från den: nya uppgifter läggs till, ändrade ändras och borttagna tas bort. Status och kommentarer i projekten rörs aldrig. Det du ändrar direkt i ett projekt förs inte tillbaka till mallen.</p>'
     . '<p>Ett projekt kan sparas som mall: högerklicka och välj <b>Spara som mall</b>.</p>',
     '<p>When you change the template, all projects created from it change: new tasks are added, changed ones are changed and deleted ones are removed. Status and comments in the projects are never touched. What you change directly in a project is not copied back to the template.</p>'
     . '<p>A project can be saved as a template: right-click and choose <b>Save as template</b>.</p>'],
    ['Vad gör jag med ett färdigt projekt?', 'What do I do with a finished project?',
     '<p>Högerklicka på projektet och välj <b>Arkivera</b>. Projektet försvinner från laptopen och från Montrika Go, men allt finns kvar: arbetsuppgifter, status, kommentarer och ritningar. Bara admin ser det, under <b>Arkiverade projekt</b> längst ned i admin, till exempel inför service. Ändringar i mallen förs inte över till ett arkiverat projekt. Högerklicka och välj <b>Ta ur arkivet</b> för att ta tillbaka det.</p>',
     '<p>Right-click the project and choose <b>Archive</b>. The project disappears from the laptop and from Montrika Go, but everything is kept: work tasks, status, comments and drawings. Only admin sees it, under <b>Archived projects</b> at the bottom of admin, for example before service. Changes to the template are not applied to an archived project. Right-click and choose <b>Restore from archive</b> to bring it back.</p>'],
    ['Hur flyttar, kopierar och ångrar jag?', 'How do I move, copy and undo?',
     '<ul><li>Dra arbetsuppgifter och mappar till en annan mapp, eller till projektets namn i sökvägen överst.</li>'
     . '<li>Markera flera med Ctrl- eller Skift-klick, Ctrl+A, eller genom att dra en ruta runt dem.</li>'
     . '<li>Ctrl+C och Ctrl+V kopierar och klistrar in, också till ett annat projekt.</li>'
     . '<li>Ctrl+Z ångrar (inte för hela projekt och mallar). Ångra försvinner när sidan laddas om.</li>'
     . '<li>F2 byter namn, Delete tar bort.</li></ul>',
     '<ul><li>Drag work tasks and folders to another folder, or to the project name in the path at the top.</li>'
     . '<li>Select several with Ctrl- or Shift-click, Ctrl+A, or by dragging a box around them.</li>'
     . '<li>Ctrl+C and Ctrl+V copy and paste, also to another project.</li>'
     . '<li>Ctrl+Z undoes (not for whole projects and templates). Undo is lost when the page is reloaded.</li>'
     . '<li>F2 changes the name, Delete deletes.</li></ul>'],
    ['Hur kopplar jag ritningar till en arbetsuppgift?', 'How do I link drawings to a work task?',
     '<p>Öppna arbetsuppgiftens Egenskaper och välj <b>Välj sidor ur ritningspärmen</b>. Klicka på sidorna som hör till uppgiften. Du kan också lägga till egna bilder (PNG eller JPG). Ritningspärmen tar PDF-filer på högst 100 MB, och projekt från en mall använder mallens pärm.</p>',
     '<p>Open the work task\'s Properties and choose <b>Choose pages from the drawing binder</b>. Click the pages that belong to the task. You can also add your own images (PNG or JPG). The drawing binder takes PDF files of at most 100 MB, and projects from a template use the template\'s binder.</p>'],
    ['Hur lägger jag in etiketter på en arbetsuppgift?', 'How do I add labels to a work task?',
     '<p>Öppna arbetsuppgiftens Egenskaper och kryssa i <b>Arbetsuppgiften har etiketter</b>. Välj typ och tejpbredd eller rulle, och skriv texten: en rad är en etikett. Förhandsvisningen visar hur etiketterna blir. Du kan också lägga till bilder som visar var etiketten ska sitta.</p>'
     . '<p>Etiketternas text och mått ändras bara i admin, aldrig på laptopen.</p>',
     '<p>Open the work task\'s Properties and tick <b>The work task has labels</b>. Choose the type and the tape width or roll, and write the text: one line is one label. The preview shows how the labels will look. You can also add images showing where the label goes.</p>'
     . '<p>The labels\' text and size are only changed in admin, never on the laptop.</p>'],
    ['Kan jag importera etiketter från en fil?', 'Can I import labels from a file?',
     '<p>Ja. Välj <b>Importera</b> i projektet eller i en mapp. Montrika läser CSV, TXT och Excel (.xlsx), och filer från DYMO ID. Du ser först vad som händer och godkänner sedan. Med <b>Exportera</b> får du alla etiketter som en CSV-fil.</p>',
     '<p>Yes. Choose <b>Import</b> in the project or in a folder. Montrika reads CSV, TXT and Excel (.xlsx), and files from DYMO ID. You first see what will happen and then approve. <b>Export</b> gives you all labels as a CSV file.</p>'],
  ]],

  ['På arbetsplatsen (laptopen)', 'At the workplace (the laptop)', [
    ['Vad visar laptopen?', 'What does the laptop show?',
     '<ul><li><b>Översikten</b>: hur långt varje projekt har kommit, och en röd ruta med det som är blockerat och varför.</li>'
     . '<li><b>Sök i arbetsuppgifter</b>: skriv ett ord, så visas uppgifterna där det finns i namnet, instruktionerna eller etiketterna.</li>'
     . '<li><b>Projektet</b>: mapparna och arbetsuppgifterna med status.</li>'
     . '<li><b>Arbetsuppgiften</b>: instruktioner, ritningar och etiketter, och för en mall statusen i varje projekt.</li></ul>'
     . '<p>Laptopen uppdateras av sig själv när någon ändrar något. Den ändrar ingenting själv: arbetet markeras i Montrika Go och allt annat ändras i admin.</p>',
     '<ul><li><b>The overview</b>: how far each project has come, and a red box with what is blocked and why.</li>'
     . '<li><b>Find in work tasks</b>: type a word to see the tasks where it appears in the name, the instructions or the labels.</li>'
     . '<li><b>The project</b>: the folders and work tasks with status.</li>'
     . '<li><b>The work task</b>: instructions, drawings and labels, and for a template the status in each project.</li></ul>'
     . '<p>The laptop updates by itself when someone changes something. It changes nothing itself: work is marked in Montrika Go and everything else is changed in admin.</p>'],
    ['Hur skriver jag ut etiketter?', 'How do I print labels?',
     '<ul><li>En arbetsuppgift: öppna den och välj <b>Skriv ut</b>.</li>'
     . '<li>Flera: välj <b>Skriv ut hela mappen</b>, eller välj flera arbetsuppgifter i mappen.</li>'
     . '<li>En etikett som inte hör till någon uppgift: <b>Tillfällig etikett</b> på projektets sida. Den sparas inte.</li></ul>'
     . '<p>Förhandsvisningen visar etiketterna; kryssa ur dem du inte vill ha. Etiketter med olika tejpbredd eller rulle skrivs ut var för sig. Utskriften sker på skrivaren som sitter i laptopen.</p>',
     '<ul><li>One work task: open it and choose <b>Print</b>.</li>'
     . '<li>Several: choose <b>Print whole folder</b>, or select several work tasks in the folder.</li>'
     . '<li>A label that belongs to no task: <b>Temporary label</b> on the project page. It is not saved.</li></ul>'
     . '<p>The preview shows the labels; untick the ones you do not want. Labels with different tape widths or rolls are printed separately. Printing happens on the printer connected to the laptop.</p>'],
    ['Vilka skrivare fungerar?', 'Which printers work?',
     '<p>Etikettskrivarna DYMO Rhino 6000+ (tejp) och cab EOS4 för Fleximark-märken (krympslang), anslutna med USB och med Windows-drivrutinen installerad. Saknas drivrutinen finns knappen <b>Hämta drivrutin</b> under fliken <b>Skrivare</b>.</p>',
     '<p>The label printers DYMO Rhino 6000+ (tape) and cab EOS4 for Fleximark markers (heat-shrink), connected with USB and with the Windows driver installed. If the driver is missing, there is a <b>Get driver</b> button under the <b>Printers</b> tab.</p>'],
    ['Vad händer om servern inte svarar?', 'What happens if the server does not respond?',
     '<p>Laptopen hämtar en kopia av serverns data var 5:e minut. Svarar servern inte på ungefär en halv minut visas kopian och en gul rad överst, och man kan fortsätta. Det som ändras sparas och skickas till servern när den svarar igen.</p>',
     '<p>The laptop fetches a copy of the server\'s data every 5 minutes. If the server does not respond for about half a minute, the copy is shown with a yellow bar at the top, and you can carry on. What is changed is saved and sent to the server when it responds again.</p>'],
  ]],

  ['På mobilen (Montrika Go)', 'On the phone (Montrika Go)', [
    ['Hur markerar jag att något är klart?', 'How do I mark something as done?',
     '<p>Under <b>Ritningar</b>: öppna projektet och mappen, och kryssa i rutan vid arbetsuppgiften. Den sparas direkt som Klar.</p>'
     . '<p>Under <b>Profil</b> och <b>Logga arbete</b>: välj mall, mapp och arbetsuppgift, kryssa i projekten och välj status. Så markeras samma uppgift i flera projekt på en gång.</p>',
     '<p>Under <b>Drawings</b>: open the project and the folder, and tick the box by the work task. It is saved at once as Done.</p>'
     . '<p>Under <b>Profile</b> and <b>Log work</b>: choose template, folder and work task, tick the projects and choose a status. This marks the same task in several projects at once.</p>'],
    ['Hur säger jag att något är blockerat?', 'How do I report that something is blocked?',
     '<p>Välj status <b>Blockerad</b> och skriv varför, till exempel att en del saknas. Orsaken måste fyllas i. Den syns direkt i den röda rutan på laptoparnas översikt. Vid <b>Pågår</b> kan du skriva en kommentar om du vill.</p>',
     '<p>Choose the status <b>Blocked</b> and write why, for example that a part is missing. The reason is required. It shows at once in the red box on the laptops\' overview. With <b>In progress</b> you can write a comment if you like.</p>'],
    ['Fungerar Montrika Go utan nät?', 'Does Montrika Go work without a network?',
     '<p>Det du redan har öppnat visas även när servern inte nås, och det du markerar sparas i mobilen och skickas när servern svarar igen.</p>',
     '<p>What you have already opened is shown even when the server cannot be reached, and what you mark is saved on the phone and sent when the server responds again.</p>'],
  ]],

  ['Underhåll och problem', 'Maintenance and problems', [
    ['Hur uppdaterar jag Montrika?', 'How do I update Montrika?',
     '<p>Ladda ned den nya versionen under Mitt konto och kör den på servern och på laptoparna. Allt ni har lagt in finns kvar.</p>'
     . '<p>Enklast är att installera alla datorer från en gemensam mapp, till exempel en nätverksmapp. Lägg sedan varje ny version där: då visas <b>Uppdatera nu</b> på datorerna som installerades därifrån, och ett klick uppdaterar dem.</p>',
     '<p>Download the new version under My account and run it on the server and on the laptops. Everything you have added is kept.</p>'
     . '<p>The easiest way is to install all computers from a shared folder, for example a network folder. Then put each new version there: <b>Update now</b> appears on the computers installed from it, and one click updates them.</p>'],
    ['Hur fungerar backupen?', 'How does the backup work?',
     '<p>Servern tar en backup varje timme när något har ändrats, och sparar dem i 60 dagar. IT-sidan visar rött om något är fel eller om backupen är gammal, och <b>Ta backup nu</b> tar en direkt. Behöver ni återställa en backup: mejla <a href="mailto:info@montrika.se">info@montrika.se</a>.</p>',
     '<p>The server takes a backup every hour when something has changed, and keeps them for 60 days. The IT page shows red if something is wrong or the backup is old, and <b>Back up now</b> takes one immediately. If you need to restore a backup: email <a href="mailto:info@montrika.se">info@montrika.se</a>.</p>'],
    ['Någon har glömt sitt lösenord', 'Someone forgot their password',
     '<p>En admin ger personen ett nytt lösenord på IT-sidan. Det egna lösenordet byts med <b>Byt mitt lösenord</b> i admin. Byter ni företagets lösenord loggas alla laptops ut; byt det när någon som kan det slutar.</p>'
     . '<p>Har ingen admin kvar sitt lösenord: mejla <a href="mailto:info@montrika.se">info@montrika.se</a>.</p>',
     '<p>An admin gives the person a new password on the IT page. You change your own password with <b>Change my password</b> in admin. Changing the company password logs out all laptops; change it when someone who knows it leaves.</p>'
     . '<p>If no admin remembers their password: email <a href="mailto:info@montrika.se">info@montrika.se</a>.</p>'],
    ['Någon har slutat', 'Someone has left',
     '<p>Stäng av personens konto på IT-sidan. Konton tas aldrig bort, så att arbetsloggen behåller namnen, men en avstängd person kan inte logga in.</p>',
     '<p>Disable the person\'s account on the IT page. Accounts are never deleted, so the work log keeps the names, but a disabled person cannot log in.</p>'],
    ['Varför blev jag spärrad?', 'Why was I locked out?',
     '<p>Efter flera fel lösenord i rad spärras inloggningen en stund, från en minut och längre för varje ny spärr. Vänta och försök igen.</p>',
     '<p>After several wrong passwords in a row, login is blocked for a while, from one minute and longer for each new block. Wait and try again.</p>'],
    ['Det står "Skrivare inte hittad"', 'It says "Printer not found"',
     '<p>Kontrollera att skrivaren är inkopplad och påslagen, och att drivrutinen är installerad i Windows (fliken <b>Skrivare</b>). Utskriften sker på datorn där Montrika-fönstret är öppet.</p>',
     '<p>Check that the printer is connected and switched on, and that the driver is installed in Windows (the <b>Printers</b> tab). Printing happens on the computer where the Montrika window is open.</p>'],
    ['Hur länge kan vi prova, och hur lägger jag in licensen?', 'How long can we try it, and how do I enter the licence?',
     '<p>Ni provar i ' . TRIAL_DAYS . ' dagar med allt, räknat från när servern startade första gången. Admin visar hur många dagar som är kvar.</p>'
     . '<p>Mejla <a href="mailto:info@montrika.se">info@montrika.se</a> när ni vill fortsätta, så får ni en faktura och en licenskod. Gå till <b>IT</b> i admin, klistra in koden under <b>Licens</b> och välj <b>Lägg in</b>.</p>',
     '<p>You try it for ' . TRIAL_DAYS . ' days with everything, counted from when the server first started. Admin shows how many days are left.</p>'
     . '<p>Email <a href="mailto:info@montrika.se">info@montrika.se</a> when you want to continue, and you will get an invoice and a licence code. Go to <b>IT</b> in admin, paste the code under <b>Licence</b> and choose <b>Enter</b>.</p>'],
    ['Vad händer när provperioden eller licensen tar slut?', 'What happens when the trial or the licence ends?',
     '<p>Montrika visar fortfarande allt, men inget kan ändras förrän en licenskod läggs in. Ingen data försvinner. När en licens går ut har ni först 14 dagar med en röd varning innan det händer.</p>',
     '<p>Montrika still shows everything, but nothing can be changed until a licence code is entered. No data is lost. When a licence expires, you first get 14 days with a red warning before that happens.</p>'],
  ]],
];

// ---------------------------------------------------------------------------
// Sidan
// ---------------------------------------------------------------------------
$T = function ($sv, $en) use ($EN) { return $EN ? $en : $sv; };

page_start('Manual', $EN);
echo '<p><a href="konto.php' . ($EN ? '?lang=en' : '') . '">← ' . $T('Mitt konto', 'My account') . '</a></p>';
echo '<h1>' . $T('Manual', 'Manual') . '</h1>';

// De två delarna som stora val överst
echo '<div class="manual-parts">'
    . '<a href="#del-1"><span>' . $T('Del 1', 'Part 1') . '</span><b>' . $T('Sätt upp Montrika', 'Set up Montrika') . '</b>'
    . $T('Från installation till att allt är igång. Görs en gång, i ordning.', 'From installation until everything is running. Done once, in order.') . '</a>'
    . '<a href="#del-2"><span>' . $T('Del 2', 'Part 2') . '</span><b>' . $T('Använda Montrika', 'Using Montrika') . '</b>'
    . $T('Frågor och svar om vardagen: i admin, på arbetsplatsen och på mobilen.', 'Questions and answers about everyday use: in admin, at the workplace and on the phone.') . '</a>'
    . '</div>';

// Del 1: alla steg utfällda, numrerade
echo '<section id="del-1"><h2 class="manual-part">' . $T('Del 1: Sätt upp Montrika', 'Part 1: Set up Montrika') . '</h2>'
    . '<p>' . $T('Gör stegen i ordning. När ni är klara är Montrika igång på servern, laptoparna och mobilerna.',
                 'Do the steps in order. When you are done, Montrika is running on the server, the laptops and the phones.') . '</p>'
    . '<ol class="manual-steps">';
foreach ($SETUP as $step) {
    echo '<li><h3>' . h($step[$L]) . '</h3>' . $step[2 + $L] . '</li>';
}
echo '</ol></section>';

// Del 2: frågor och svar per grupp
echo '<section id="del-2"><h2 class="manual-part">' . $T('Del 2: Använda Montrika', 'Part 2: Using Montrika') . '</h2>'
    . '<p>' . $T('Klicka på en fråga för att se svaret.', 'Click a question to see the answer.') . '</p>';
foreach ($USE as $group) {
    echo '<div class="manual-group"><h3>' . h($group[$L]) . '</h3>';
    foreach ($group[2] as $q) {
        echo '<details><summary>' . h($q[$L]) . '</summary><div class="manual-answer">' . $q[2 + $L] . '</div></details>';
    }
    echo '</div>';
}
echo '</section>';
echo '<p class="privacy">' . $T('Hittar du inte svaret? Mejla <a href="mailto:info@montrika.se">info@montrika.se</a>.',
                                'Can\'t find the answer? Email <a href="mailto:info@montrika.se">info@montrika.se</a>.') . '</p>';
page_end($EN);
