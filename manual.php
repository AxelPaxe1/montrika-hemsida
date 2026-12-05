<?php
// manual.php – Montrikas manual för kunderna: en kurs i steg, och frågor och svar under varje steg.
// Bara för inloggade (samma inloggning som konto.php). ?lang=en ger engelska.
// Texten beskriver programmet som det ser ut nu: ändra här när Montrika ändras (knappnamn, steg, gränser).
// Varje fråga: [fråga på svenska, fråga på engelska, svar på svenska, svar på engelska]. Svaren är HTML.

require __DIR__ . '/inc/bas.php';

$EN = (isset($_GET['lang']) && $_GET['lang'] === 'en');
$L = $EN ? 1 : 0;

start_session();
if (empty($_SESSION['account_id'])) {
    redirect('konto.php' . ($EN ? '?lang=en' : ''));
}

$SECTIONS = [
  ['Kom igång', 'Getting started', [
    ['Vad behöver vi?', 'What do we need?',
     '<ul><li>En Windows-dator (10 eller 11) som är på medan ni arbetar. Den blir <b>servern</b>: där sparas all data.</li>'
     . '<li>Datorer vid maskinerna (laptops) och mobiler, i samma nätverk som servern.</li>'
     . '<li>Etikettskrivare behövs bara om ni vill skriva ut etiketter.</li></ul>'
     . '<p>Montrika körs helt i ert eget nätverk. Ingen data skickas till oss eller till någon annan.</p>',
     '<ul><li>A Windows computer (10 or 11) that is on while you work. It becomes the <b>server</b>: all data is stored there.</li>'
     . '<li>Computers at the machines (laptops) and phones, on the same network as the server.</li>'
     . '<li>Label printers are only needed if you want to print labels.</li></ul>'
     . '<p>Montrika runs entirely in your own network. No data is sent to us or to anyone else.</p>'],
    ['Hur installerar jag servern?', 'How do I install the server?',
     '<ol><li>Ladda ned Montrika under Mitt konto och kör filen på datorn som ska vara server.</li>'
     . '<li>Kryssa i <b>Kör Montrika-servern i bakgrunden när jag loggar in (nås från mobilen)</b>.</li>'
     . '<li>Frågar Windows brandvägg om Montrika får använda nätverket: tillåt det för privata nätverk (eller domännätverk).</li></ol>'
     . '<p>Servern startar när någon loggar in i Windows på den datorn, så låt datorn vara inloggad.</p>'
     . '<p>Windows kan visa "Windows skyddade datorn" eftersom installationsfilen inte är signerad än. Välj <b>Mer information</b> och <b>Kör ändå</b>, eller be er IT om hjälp.</p>',
     '<ol><li>Download Montrika under My account and run the file on the computer that will be the server.</li>'
     . '<li>Tick <b>Run the Montrika server in the background when I log in (reachable from the phone)</b>.</li>'
     . '<li>If Windows Firewall asks whether Montrika may use the network, allow it for private (or domain) networks.</li></ol>'
     . '<p>The server starts when someone logs in to Windows on that computer, so keep the computer logged in.</p>'
     . '<p>Windows may show "Windows protected your PC" because the installer is not signed yet. Choose <b>More info</b> and <b>Run anyway</b>, or ask your IT department.</p>'],
    ['Hur loggar jag in första gången?', 'How do I log in the first time?',
     '<p>Öppna Montrika på servern. Första gången visas <b>Skapa adminkonto</b>: skriv ditt namn, din mejladress och ett lösenord på minst 10 tecken. Du kommer direkt till admin.</p>'
     . '<p>Det första adminkontot går bara att skapa på datorn där Montrika är installerad, och bara en gång. Fler konton skapar du sedan på IT-sidan.</p>',
     '<p>Open Montrika on the server. The first time, <b>Create admin account</b> is shown: enter your name, your email address and a password of at least 10 characters. You go straight to admin.</p>'
     . '<p>The first admin account can only be created on the computer where Montrika is installed, and only once. You then create more accounts on the IT page.</p>'],
    ['I vilken ordning ska vi göra saker?', 'In which order should we do things?',
     '<ol><li>Skapa ditt adminkonto (ovan).</li><li>Sätt <b>Företagets lösenord</b> och företagets namn (för laptoparna).</li>'
     . '<li>Skapa konton åt de anställda på IT-sidan.</li><li>Lägg upp en mall med mappar och arbetsuppgifter, och skapa maskinerna från den.</li>'
     . '<li>Installera Montrika på laptoparna och koppla dem till servern.</li><li>Anslut mobilerna med QR-koden.</li>'
     . '<li>Välj en andra plats för backupen på IT-sidan.</li></ol>',
     '<ol><li>Create your admin account (above).</li><li>Set the <b>Company password</b> and the company name (for the laptops).</li>'
     . '<li>Create accounts for the employees on the IT page.</li><li>Add a template with folders and work tasks, and create the machines from it.</li>'
     . '<li>Install Montrika on the laptops and connect them to the server.</li><li>Connect the phones with the QR code.</li>'
     . '<li>Choose a second location for the backup on the IT page.</li></ol>'],
  ]],

  ['Konton och inloggning', 'Accounts and login', [
    ['Vilka sätt finns det att logga in?', 'What ways are there to log in?',
     '<ul><li><b>Admin</b> (i programmet): arbetsledare och IT, med mejladress och eget lösenord. Lägger upp och ändrar allt. Inloggningen gäller 8 timmar.</li>'
     . '<li><b>Företag</b> (i programmet): de delade laptoparna vid maskinerna, med ett gemensamt lösenord. Visar arbetsuppgifter och ritningar, och skriver ut. Ändrar ingenting.</li>'
     . '<li><b>Montrika Go</b> (mobilen): varje anställd med mejladress och eget lösenord. Här markeras arbetet som klart, pågående eller blockerat.</li></ul>',
     '<ul><li><b>Admin</b> (in the program): supervisors and IT, with email address and their own password. Adds and changes everything. The login lasts 8 hours.</li>'
     . '<li><b>Company</b> (in the program): the shared laptops at the machines, with one shared password. Shows work tasks and drawings, and prints. Changes nothing.</li>'
     . '<li><b>Montrika Go</b> (the phone): each employee with email address and their own password. This is where work is marked as done, in progress or blocked.</li></ul>'],
    ['Hur skapar jag konton åt de anställda?', 'How do I create accounts for the employees?',
     '<p>Gå till <b>IT</b> i admin och välj <b>Nytt konto</b>. Fyll i mejladress, namn, roll och ett lösenord på minst 10 tecken, och ge personen lösenordet. <b>Anställd</b> loggar in i Montrika Go; <b>Arbetsledare</b> och <b>Admin</b> kan också logga in i admin.</p>'
     . '<p>Konton tas aldrig bort, bara stängs av, så att arbetsloggen behåller namnen. En avstängd person kan inte logga in.</p>',
     '<p>Go to <b>IT</b> in admin and choose <b>New account</b>. Enter email address, name, role and a password of at least 10 characters, and give the person the password. <b>Employee</b> logs in to Montrika Go; <b>Supervisor</b> and <b>Admin</b> can also log in to admin.</p>'
     . '<p>Accounts are never deleted, only disabled, so the work log keeps the names. A disabled person cannot log in.</p>'],
    ['Hur sätter jag företagets lösenord?', 'How do I set the company password?',
     '<p>Välj <b>Företagets lösenord</b> överst i admin. Skriv företagets namn (visas på laptoparna) och ett lösenord. Laptoparna loggar in med <b>Företag</b> och det lösenordet.</p>'
     . '<p>Byter du lösenordet loggas alla laptops ut. Byt det när någon som kan lösenordet slutar.</p>',
     '<p>Choose <b>Company password</b> at the top of admin. Enter the company name (shown on the laptops) and a password. The laptops log in with <b>Company</b> and that password.</p>'
     . '<p>Changing the password logs out all laptops. Change it when someone who knows the password leaves.</p>'],
    ['Någon har glömt sitt lösenord', 'Someone forgot their password',
     '<p>En admin ger personen ett nytt lösenord på IT-sidan. Det egna lösenordet byts med <b>Byt mitt lösenord</b> i admin.</p>'
     . '<p>Har ingen admin kvar sitt lösenord: mejla <a href="mailto:info@montrika.se">info@montrika.se</a>.</p>',
     '<p>An admin gives the person a new password on the IT page. You change your own password with <b>Change my password</b> in admin.</p>'
     . '<p>If no admin remembers their password: email <a href="mailto:info@montrika.se">info@montrika.se</a>.</p>'],
    ['Varför blev jag spärrad?', 'Why was I locked out?',
     '<p>Efter flera fel lösenord i rad spärras inloggningen en stund, från en minut och längre för varje ny spärr. Vänta och försök igen.</p>',
     '<p>After several wrong passwords in a row, login is blocked for a while, from one minute and longer for each new block. Wait and try again.</p>'],
  ]],

  ['Maskiner, mappar och arbetsuppgifter', 'Machines, folders and work tasks', [
    ['Hur är det uppbyggt?', 'How is it organised?',
     '<p>Varje <b>maskin</b> har <b>mappar</b> (och mappar i mappar), och i mapparna ligger <b>arbetsuppgifterna</b>. En arbetsuppgift har namn, instruktioner, ritningar och en status: Ej påbörjad, Pågår, Klar eller Blockerad.</p>'
     . '<p>Admin fungerar som utforskaren i Windows: dubbelklicka för att öppna, ← eller Backspace för att gå upp, högerklicka för Egenskaper, Byt namn, Kopiera, Klistra in och Ta bort.</p>',
     '<p>Each <b>machine</b> has <b>folders</b> (and folders inside folders), and the folders contain the <b>work tasks</b>. A work task has a name, instructions, drawings and a status: Not started, In progress, Done or Blocked.</p>'
     . '<p>Admin works like File Explorer in Windows: double-click to open, ← or Backspace to go up, right-click for Properties, Change name, Copy, Paste and Delete.</p>'],
    ['Vad är en mall?', 'What is a template?',
     '<p>En mall är en maskintyp: mappar, arbetsuppgifter och ritningar som är lika på alla maskiner av typen. Skapa mallen en gång och skapa maskinerna med <b>Ny maskin</b> och <b>Utgå från mall</b>.</p>'
     . '<p>Ändrar du mallen ändras alla maskiner som skapats från den: nya uppgifter läggs till, ändrade ändras och borttagna tas bort. Status och kommentarer på maskinerna rörs aldrig. Det du ändrar direkt på en maskin förs inte tillbaka till mallen.</p>'
     . '<p>En maskin kan också sparas som mall: högerklicka och välj <b>Spara som mall</b>.</p>',
     '<p>A template is a machine type: folders, work tasks and drawings that are the same on all machines of that type. Create the template once and create the machines with <b>New machine</b> and <b>Start from template</b>.</p>'
     . '<p>When you change the template, all machines created from it change: new tasks are added, changed ones are changed and deleted ones are removed. Status and comments on the machines are never touched. What you change directly on a machine is not copied back to the template.</p>'
     . '<p>A machine can also be saved as a template: right-click and choose <b>Save as template</b>.</p>'],
    ['Hur lägger jag till mappar och arbetsuppgifter?', 'How do I add folders and work tasks?',
     '<p>Öppna maskinen eller mallen och välj <b>Ny mapp</b> eller <b>Ny arbetsuppgift</b>. Skriv namnet och tryck Enter: nästa tomma rad öppnas direkt, så du kan skriva många i rad. Tom rad och Enter, eller Esc, avslutar.</p>',
     '<p>Open the machine or template and choose <b>New folder</b> or <b>New work task</b>. Type the name and press Enter: the next empty row opens at once, so you can type many in a row. An empty row and Enter, or Esc, finishes.</p>'],
    ['Hur skriver jag instruktioner?', 'How do I write instructions?',
     '<p>Dubbelklicka på arbetsuppgiften (eller högerklicka och välj <b>Egenskaper</b>). Skriv i <b>Instruktioner</b> och välj <b>Spara</b>. Instruktionerna visas på laptoparna och i Montrika Go.</p>',
     '<p>Double-click the work task (or right-click and choose <b>Properties</b>). Write in <b>Instructions</b> and choose <b>Save</b>. The instructions are shown on the laptops and in Montrika Go.</p>'],
    ['Hur flyttar, kopierar och ångrar jag?', 'How do I move, copy and undo?',
     '<ul><li>Dra arbetsuppgifter och mappar till en annan mapp, eller till maskinens namn i sökvägen överst.</li>'
     . '<li>Markera flera med Ctrl- eller Skift-klick, Ctrl+A, eller genom att dra en ruta runt dem.</li>'
     . '<li>Ctrl+C och Ctrl+V kopierar och klistrar in, också till en annan maskin.</li>'
     . '<li>Ctrl+Z ångrar (inte för hela maskiner och mallar). Ångra försvinner när sidan laddas om.</li>'
     . '<li>F2 byter namn, Delete tar bort.</li></ul>',
     '<ul><li>Drag work tasks and folders to another folder, or to the machine name in the path at the top.</li>'
     . '<li>Select several with Ctrl- or Shift-click, Ctrl+A, or by dragging a box around them.</li>'
     . '<li>Ctrl+C and Ctrl+V copy and paste, also to another machine.</li>'
     . '<li>Ctrl+Z undoes (not for whole machines and templates). Undo is lost when the page is reloaded.</li>'
     . '<li>F2 changes the name, Delete deletes.</li></ul>'],
  ]],

  ['Ritningar och bilder', 'Drawings and images', [
    ['Hur lägger jag in ritningar?', 'How do I add drawings?',
     '<p>Öppna maskinen eller mallen och välj <b>Ritningspärm</b>. Lägg in PDF-filen med ritningarna (högst 100 MB per fil). Maskiner som skapats från en mall använder mallens ritningspärm.</p>',
     '<p>Open the machine or template and choose <b>Drawing binder</b>. Add the PDF file with the drawings (at most 100 MB per file). Machines created from a template use the template\'s drawing binder.</p>'],
    ['Hur kopplar jag ritningar till en arbetsuppgift?', 'How do I link drawings to a work task?',
     '<p>Öppna arbetsuppgiftens Egenskaper och välj <b>Välj sidor ur ritningspärmen</b>. Klicka på sidorna som hör till uppgiften. Du kan också lägga till egna bilder (PNG eller JPG). Sidorna och bilderna visas vid uppgiften på laptopen och i Montrika Go.</p>',
     '<p>Open the work task\'s Properties and choose <b>Choose pages from the drawing binder</b>. Click the pages that belong to the task. You can also add your own images (PNG or JPG). The pages and images are shown with the task on the laptop and in Montrika Go.</p>'],
  ]],

  ['Laptopen vid maskinen', 'The laptop at the machine', [
    ['Hur installerar jag Montrika på en laptop?', 'How do I install Montrika on a laptop?',
     '<ol><li>Installera Montrika på laptopen (utan att kryssa i servern i bakgrunden).</li>'
     . '<li>Ta reda på serverns adress: välj <b>Anslut Montrika Go</b> i admin på servern. Adressen ser ut som <code>http://192.168.1.50:8000</code>.</li>'
     . '<li>Högerklicka på genvägen Montrika, välj <b>Egenskaper</b> och lägg till <code> --server http://192.168.1.50:8000</code> (med er adress) sist i <b>Mål</b>.</li>'
     . '<li>Starta Montrika med genvägen en gång. Adressen sparas, så sedan kan genvägen ändras tillbaka.</li>'
     . '<li>Logga in med <b>Företag</b> och företagets lösenord.</li></ol>'
     . '<p>Laptopen visar då serverns data. Utskrift sker alltid på skrivaren som sitter i laptopen.</p>',
     '<ol><li>Install Montrika on the laptop (without ticking the background server).</li>'
     . '<li>Find the server\'s address: choose <b>Connect Montrika Go</b> in admin on the server. The address looks like <code>http://192.168.1.50:8000</code>.</li>'
     . '<li>Right-click the Montrika shortcut, choose <b>Properties</b> and add <code> --server http://192.168.1.50:8000</code> (with your address) at the end of <b>Target</b>.</li>'
     . '<li>Start Montrika with the shortcut once. The address is saved, so the shortcut can then be changed back.</li>'
     . '<li>Log in with <b>Company</b> and the company password.</li></ol>'
     . '<p>The laptop then shows the server\'s data. Printing always happens on the printer connected to the laptop.</p>'],
    ['Vad visar laptopen?', 'What does the laptop show?',
     '<ul><li><b>Översikten</b>: hur långt varje maskin har kommit, och en röd ruta med det som är blockerat och varför.</li>'
     . '<li><b>Sök i arbetsuppgifter</b>: skriv ett ord, så visas uppgifterna där det finns i namnet, instruktionerna eller etiketterna.</li>'
     . '<li><b>Maskinen</b>: mapparna och arbetsuppgifterna med status.</li>'
     . '<li><b>Arbetsuppgiften</b>: instruktioner, ritningar och etiketter, och för en mall statusen på varje maskin.</li>'
     . '<li><b>Logg</b>: vem som gjort vad, dag för dag.</li></ul>'
     . '<p>Laptopen uppdateras av sig själv när någon ändrar något. Den ändrar ingenting själv: arbetet markeras i Montrika Go och allt annat ändras i admin.</p>',
     '<ul><li><b>The overview</b>: how far each machine has come, and a red box with what is blocked and why.</li>'
     . '<li><b>Find in work tasks</b>: type a word to see the tasks where it appears in the name, the instructions or the labels.</li>'
     . '<li><b>The machine</b>: the folders and work tasks with status.</li>'
     . '<li><b>The work task</b>: instructions, drawings and labels, and for a template the status on each machine.</li>'
     . '<li><b>Log</b>: who did what, day by day.</li></ul>'
     . '<p>The laptop updates by itself when someone changes something. It changes nothing itself: work is marked in Montrika Go and everything else is changed in admin.</p>'],
    ['Vad händer om servern inte svarar?', 'What happens if the server does not respond?',
     '<p>Laptopen hämtar en kopia av serverns data var 5:e minut. Svarar servern inte på ungefär en halv minut visas kopian och en gul rad överst, och man kan fortsätta. Det som ändras sparas och skickas till servern när den svarar igen.</p>',
     '<p>The laptop fetches a copy of the server\'s data every 5 minutes. If the server does not respond for about half a minute, the copy is shown with a yellow bar at the top, and you can carry on. What is changed is saved and sent to the server when it responds again.</p>'],
  ]],

  ['Montrika Go på mobilen', 'Montrika Go on the phone', [
    ['Hur får jag in Montrika Go på mobilen?', 'How do I get Montrika Go on the phone?',
     '<ol><li>Välj <b>Anslut Montrika Go</b> i admin eller på laptopen. En QR-kod visas.</li>'
     . '<li>Skanna koden med mobilens kamera. Mobilen måste vara i samma nätverk som servern.</li>'
     . '<li>Logga in med din mejladress och ditt lösenord.</li>'
     . '<li>Lägg till sidan på hemskärmen (i webbläsarens meny), så öppnas den som en app.</li></ol>'
     . '<p>Når mobilen inte servern, fråga er IT om mobilerna får nå datorer i nätverket.</p>',
     '<ol><li>Choose <b>Connect Montrika Go</b> in admin or on the laptop. A QR code is shown.</li>'
     . '<li>Scan the code with the phone\'s camera. The phone must be on the same network as the server.</li>'
     . '<li>Log in with your email address and your password.</li>'
     . '<li>Add the page to the home screen (in the browser menu), so it opens like an app.</li></ol>'
     . '<p>If the phone cannot reach the server, ask your IT department whether phones may reach computers in the network.</p>'],
    ['Hur markerar jag att något är klart?', 'How do I mark something as done?',
     '<p>Under <b>Ritningar</b>: öppna maskinen och mappen, och kryssa i rutan vid arbetsuppgiften. Den sparas direkt som Klar.</p>'
     . '<p>Under <b>Profil</b> och <b>Logga arbete</b>: välj mall, mapp och arbetsuppgift, kryssa i maskinerna och välj status. Så markeras samma uppgift på flera maskiner på en gång.</p>',
     '<p>Under <b>Drawings</b>: open the machine and the folder, and tick the box by the work task. It is saved at once as Done.</p>'
     . '<p>Under <b>Profile</b> and <b>Log work</b>: choose template, folder and work task, tick the machines and choose a status. This marks the same task on several machines at once.</p>'],
    ['Hur säger jag att något är blockerat?', 'How do I report that something is blocked?',
     '<p>Välj status <b>Blockerad</b> och skriv varför, till exempel att en del saknas. Orsaken måste fyllas i. Den syns direkt i den röda rutan på laptoparnas översikt. Vid <b>Pågår</b> kan du skriva en kommentar om du vill.</p>',
     '<p>Choose the status <b>Blocked</b> and write why, for example that a part is missing. The reason is required. It shows at once in the red box on the laptops\' overview. With <b>In progress</b> you can write a comment if you like.</p>'],
    ['Fungerar Montrika Go utan nät?', 'Does Montrika Go work without a network?',
     '<p>Det du redan har öppnat visas även när servern inte nås, och det du markerar sparas i mobilen och skickas när servern svarar igen.</p>',
     '<p>What you have already opened is shown even when the server cannot be reached, and what you mark is saved on the phone and sent when the server responds again.</p>'],
  ]],

  ['Etiketter och utskrift', 'Labels and printing', [
    ['Vilka skrivare fungerar?', 'Which printers work?',
     '<p>Etikettskrivarna DYMO Rhino 6000+ (tejp) och cab EOS4 för Fleximark-märken (krympslang). Skrivaren ansluts till datorn med USB och Windows-drivrutinen installeras. Montrika hittar skrivaren själv, och fliken <b>Skrivare</b> på laptopen visar om den är hittad och inkopplad. Saknas drivrutinen finns knappen <b>Hämta drivrutin</b>.</p>',
     '<p>The label printers DYMO Rhino 6000+ (tape) and cab EOS4 for Fleximark markers (heat-shrink). The printer is connected to the computer with USB and the Windows driver is installed. Montrika finds the printer itself, and the <b>Printers</b> tab on the laptop shows whether it is found and connected. If the driver is missing, there is a <b>Get driver</b> button.</p>'],
    ['Hur lägger jag in etiketter på en arbetsuppgift?', 'How do I add labels to a work task?',
     '<p>Öppna arbetsuppgiftens Egenskaper och kryssa i <b>Arbetsuppgiften har etiketter</b>. Välj typ och tejpbredd eller rulle, och skriv texten: en rad är en etikett. Förhandsvisningen visar hur etiketterna blir. Du kan också lägga till bilder som visar var etiketten ska sitta.</p>'
     . '<p>Etiketternas text och mått ändras bara i admin, aldrig på laptopen.</p>',
     '<p>Open the work task\'s Properties and tick <b>The work task has labels</b>. Choose the type and the tape width or roll, and write the text: one line is one label. The preview shows how the labels will look. You can also add images showing where the label goes.</p>'
     . '<p>The labels\' text and size are only changed in admin, never on the laptop.</p>'],
    ['Hur skriver jag ut?', 'How do I print?',
     '<ul><li>En arbetsuppgift: öppna den på laptopen och välj <b>Skriv ut</b>.</li>'
     . '<li>Flera: välj <b>Skriv ut hela mappen</b>, eller välj flera arbetsuppgifter i mappen.</li>'
     . '<li>En tillfällig etikett som inte hör till någon uppgift: <b>Tillfällig etikett</b> på maskinens sida. Den sparas inte.</li></ul>'
     . '<p>Förhandsvisningen visar etiketterna; kryssa ur dem du inte vill ha. Etiketter med olika tejpbredd eller rulle skrivs ut var för sig.</p>',
     '<ul><li>One work task: open it on the laptop and choose <b>Print</b>.</li>'
     . '<li>Several: choose <b>Print whole folder</b>, or select several work tasks in the folder.</li>'
     . '<li>A one-off label that belongs to no task: <b>Temporary label</b> on the machine page. It is not saved.</li></ul>'
     . '<p>The preview shows the labels; untick the ones you do not want. Labels with different tape widths or rolls are printed separately.</p>'],
    ['Kan jag importera etiketter från en fil?', 'Can I import labels from a file?',
     '<p>Ja. Välj <b>Importera</b> på maskinen eller i en mapp. Montrika läser CSV, TXT och Excel (.xlsx), och filer från DYMO ID. Du ser först vad som händer och godkänner sedan. Med <b>Exportera</b> får du alla etiketter som en CSV-fil.</p>',
     '<p>Yes. Choose <b>Import</b> on the machine or in a folder. Montrika reads CSV, TXT and Excel (.xlsx), and files from DYMO ID. You first see what will happen and then approve. <b>Export</b> gives you all labels as a CSV file.</p>'],
    ['Det står "Skrivare inte hittad"', 'It says "Printer not found"',
     '<p>Kontrollera att skrivaren är inkopplad och påslagen, och att drivrutinen är installerad i Windows (fliken <b>Skrivare</b>). Utskriften sker på datorn där Montrika-fönstret är öppet.</p>',
     '<p>Check that the printer is connected and switched on, and that the driver is installed in Windows (the <b>Printers</b> tab). Printing happens on the computer where the Montrika window is open.</p>'],
  ]],

  ['Backup och uppdatering', 'Backup and updates', [
    ['Hur fungerar backupen?', 'How does the backup work?',
     '<p>Servern tar en backup varje timme när något har ändrats, och sparar dem i 60 dagar. Välj en <b>andra plats</b> på IT-sidan, till exempel en nätverksmapp, så att backupen finns kvar om datorn går sönder. IT-sidan visar rött om något är fel eller om backupen är gammal. <b>Ta backup nu</b> tar en direkt.</p>'
     . '<p>Behöver ni återställa en backup: mejla <a href="mailto:info@montrika.se">info@montrika.se</a>.</p>',
     '<p>The server takes a backup every hour when something has changed, and keeps them for 60 days. Choose a <b>second location</b> on the IT page, for example a network folder, so the backup survives if the computer breaks. The IT page shows red if something is wrong or the backup is old. <b>Back up now</b> takes one immediately.</p>'
     . '<p>If you need to restore a backup: email <a href="mailto:info@montrika.se">info@montrika.se</a>.</p>'],
    ['Hur uppdaterar jag Montrika?', 'How do I update Montrika?',
     '<p>Ladda ned den nya versionen under Mitt konto och kör den på servern och på laptoparna. Allt ni har lagt in finns kvar.</p>'
     . '<p>Enklast är att installera alla datorer från en gemensam mapp, till exempel en nätverksmapp. Lägg sedan varje ny version där: då visas <b>Uppdatera nu</b> på datorerna som installerades därifrån, och ett klick uppdaterar dem.</p>',
     '<p>Download the new version under My account and run it on the server and on the laptops. Everything you have added is kept.</p>'
     . '<p>The easiest way is to install all computers from a shared folder, for example a network folder. Then put each new version there: <b>Update now</b> appears on the computers installed from it, and one click updates them.</p>'],
  ]],

  ['Licens', 'Licence', [
    ['Hur länge kan vi prova?', 'How long can we try it?',
     '<p>I ' . TRIAL_DAYS . ' dagar med allt, räknat från när servern startade första gången. Admin visar hur många dagar som är kvar.</p>',
     '<p>For ' . TRIAL_DAYS . ' days with everything, counted from when the server first started. Admin shows how many days are left.</p>'],
    ['Hur lägger jag in licenskoden?', 'How do I enter the licence code?',
     '<p>Mejla <a href="mailto:info@montrika.se">info@montrika.se</a> när ni vill fortsätta, så får ni en faktura och en licenskod. Gå till <b>IT</b> i admin, klistra in koden under <b>Licens</b> och välj <b>Lägg in</b>. Företagets namn i Montrika måste vara samma som i licensen.</p>',
     '<p>Email <a href="mailto:info@montrika.se">info@montrika.se</a> when you want to continue, and you will get an invoice and a licence code. Go to <b>IT</b> in admin, paste the code under <b>Licence</b> and choose <b>Enter</b>. The company name in Montrika must match the licence.</p>'],
    ['Vad händer när provperioden eller licensen tar slut?', 'What happens when the trial or the licence ends?',
     '<p>Montrika visar fortfarande allt, men inget kan ändras förrän en licenskod läggs in. Ingen data försvinner. När en licens går ut har ni först 14 dagar med en röd varning innan det händer.</p>',
     '<p>Montrika still shows everything, but nothing can be changed until a licence code is entered. No data is lost. When a licence expires, you first get 14 days with a red warning before that happens.</p>'],
  ]],
];

page_start($EN ? 'Manual' : 'Manual', $EN);
echo '<p><a href="konto.php' . ($EN ? '?lang=en' : '') . '">← ' . ($EN ? 'My account' : 'Mitt konto') . '</a></p>';
echo '<h1>' . ($EN ? 'Manual' : 'Manual') . '</h1>';
echo '<p>' . ($EN ? 'Step by step from installation to everyday use. Click a question to see the answer.'
                  : 'Steg för steg från installation till vardagen. Klicka på en fråga för att se svaret.') . '</p>';

// Innehåll: ett steg per avsnitt
echo '<ol class="manual-toc">';
foreach ($SECTIONS as $n => $section) {
    echo '<li><a href="#steg-' . ($n + 1) . '">' . h($section[$L]) . '</a></li>';
}
echo '</ol>';

foreach ($SECTIONS as $n => $section) {
    echo '<section class="manual-step" id="steg-' . ($n + 1) . '"><h2>' . ($n + 1) . '. ' . h($section[$L]) . '</h2>';
    foreach ($section[2] as $q) {
        echo '<details><summary>' . h($q[$L]) . '</summary><div class="manual-answer">' . $q[2 + $L] . '</div></details>';
    }
    echo '</section>';
}
echo '<p class="privacy">' . ($EN ? 'Can\'t find the answer? Email <a href="mailto:info@montrika.se">info@montrika.se</a>.'
                                  : 'Hittar du inte svaret? Mejla <a href="mailto:info@montrika.se">info@montrika.se</a>.') . '</p>';
page_end($EN);
