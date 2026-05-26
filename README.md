# Låst innehåll (WordPress Plugin)

**Låst innehåll** är ett kraftfullt, säkert och professionellt WordPress-plugin för att begränsa åtkomst till inlägg, sidor och Custom Post Types (CPT) bakom specifika "lås". En besökare kan tilldelas tillgång till ett eller flera av dessa lås.

Pluginet är byggt enligt moderna WordPress Coding Standards (WPCS) med objektorienterad PHP, inbyggd säkerhetsvalidering (nonces, behörighetskontroller, escaping) samt enterprise-anpassad bypass-logik för verifierade sökrobotar (t.ex. Googlebot).

---

## Innehållsförteckning
1. [Funktioner](#funktioner)
2. [Installation](#installation)
3. [Inställningar och konfiguration](#inställningar-och-konfiguration)
4. [Användarinstruktioner](#användarinstruktioner)
   - [Skapa ett lås](#1-skapa-ett-lås)
   - [Lås ett inlägg eller en sida](#2-lås-ett-inlägg-eller-en-sida)
   - [Tilldela låsbehörighet till användare](#3-tilldela-låsbehörighet-till-användare)
5. [SEO & Sökrobot-verifiering (Teknisk beskrivning)](#seo--sökrobot-verifiering-teknisk-beskrivning)
6. [Utvecklarinformation](#utvecklarinformation)

---

## Funktioner

* **Ett lås per inlägg:** Begränsa enkelt ett inlägg, en sida eller en CPT till ett specifikt lås via en ren rullgardinsmeny (dropdown) i redigeraren.
* **Flexibla användarbehörigheter:** Administratörer kan tilldela en eller flera nycklar (låsbehörigheter) till specifika användare via WP-profilsidan.
* **Två blockeringsmetoder:**
  1. **Ersätt innehåll:** Ersätter inläggets text med ett anpassningsbart blockeringsmeddelande (sidan behåller sin layout och är SEO-vänlig).
  2. **Omdirigering:** Skickar automatiskt obehöriga användare till en anpassad URL (t.ex. en registrerings- eller medlemskapssida).
* **Visuell editor för blockeringsmeddelande:** Skriv och formatera meddelandet för låsta sidor direkt i WordPress inbyggda WYSIWYG-redigerare.
* **Sökmotorvänligt (SEO Bypass):** Möjlighet att låta kända sökrobotar läsa låst innehåll. Inkluderar avancerad DNS-validering mot IP-spoofing och intelligent cachelagring.
* **Premium-design:** Ett modernt, responsivt och centrerat blockeringskort med en subtilt animerad hänglås-ikon.

---

## Installation

1. Ladda ner eller kopiera mappen `last-innehall`.
2. Ladda upp mappen till din WordPress-installation under katalogen `/wp-content/plugins/`.
3. Gå till **Tillägg** (Plugins) i din WordPress-adminpanel och klicka på **Aktivera** under **Låst innehåll**.

---

## Inställningar och konfiguration

Efter aktivering hittar du pluginets inställningar under **Inställningar > Låst innehåll** i adminmenyn.

* **Posttyper att låsa:** Kryssa i de inläggstyper (t.ex. Inlägg, Sidor, Custom Post Types) som ska kunna låsas.
* **Åtgärd vid blockering:** Välj om obehöriga ska omdirigeras eller om innehållet ska ersättas med ett låskort.
* **Omdirigerings-URL:** Om omdirigering valts, ange den fullständiga URL:en (t.ex. `https://dinsajt.se/bli-medlem/`).
* **Blockeringsmeddelande:** Använd editorn för att skriva meddelandet. Du kan använda HTML-kod, rubriker, länkar eller knappar.

---

## Användarinstruktioner

### 1. Skapa ett lås
Lås hanteras som en dold taxonomi i WordPress.
1. Gå till **Inlägg > Locks** (eller motsvarande under din valda CPT).
2. Skapa ett nytt lås, t.ex. "Guldmedlem" eller "Beta-testare".
3. **SEO-inställning:** Om du vill att Google och andra sökmotorer ska kunna indexera innehållet bakom detta lås, kryssa i rutan **Allow Search Engines** (Tillåt sökmotorer).
4. Klicka på **Lägg till nytt lås**.

### 2. Lås ett inlägg eller en sida
1. Öppna redigeraren för det inlägg eller den sida du vill låsa.
2. I sidopanelen hittar du rutan **Låsinställningar** (Lock Settings).
3. Välj önskat lås i dropdown-menyn. Om inlägget ska vara öppet för alla lämnar du valet på `-- Inget lås (Öppet) --`.
4. Spara eller uppdatera inlägget.

### 3. Tilldela låsbehörighet till användare
1. Gå till **Användare** i adminmenyn och redigera en användare.
2. Skrolla ner till sektionen **Behörigheter för Låst innehåll**.
3. Under **Tilldelade lås**, kryssa i de lås som användaren ska ha behörighet att öppna.
4. Klicka på **Uppdatera användare**.

---

## SEO & Sökrobot-verifiering (Teknisk beskrivning)

Om ett inlägg är låst med ett lås där **Allow Search Engines** är aktiverat, körs en avancerad validering av besökarens IP och User Agent för att förhindra att obehöriga användare låtsas vara Googlebot (User Agent spoofing):

1. **User Agent-kontroll:** Först kontrolleras om besökarens `User-Agent` innehåller `Googlebot` eller `Bingbot`.
2. **Transient-cache:** För att spara systemresurser och förhindra DNS-överbelastning kontrolleras om IP-adressen har validerats under de senaste **12 timmarna** via WordPress Transients API. Om en cacheträff finns används detta resultat direkt.
3. **Reverse DNS (rDNS):** Pluginet gör en sökning av IP-adressen (via PHP `gethostbyaddr()`) för att hämta dess värdnamn och verifierar att det slutar på `.googlebot.com`, `.google.com` eller `.search.msn.com`.
4. **Forward DNS:** Värdnamnet slås sedan upp igen (via `gethostbyname()`) för att kontrollera att det pekar tillbaka på besökarens ursprungliga IP-adress.
5. **Sparning:** Resultatet (`verified` eller `spoofed`) sparas i cachen i 12 timmar. Godkända sökrobotar släpps igenom till det fulla innehållet, medan fejkade robotar blockeras.

---

## Utvecklarinformation

### Kodstandarder och arkitektur
* **Objektorienterat:** Modulär struktur uppdelad på specifika klasser (`LI_Taxonomy`, `LI_Admin`, `LI_Meta_Box`, `LI_Restriction`).
* **Säkerhet:** Alla sparfunktioner validerar nonces och kontrollerar användarkapaciteter via `current_user_can()`. Utdata är konsekvent escapat.
* **Text Domain:** `last-innehall` (redo för översättning).
* **Prefixing:** Alla globala element är prefixade med `LI_` eller `li_`.
* **CSS-filer:** Enqueuas enbart på sidor där ett blockeringsmeddelande visas för att minimera laddningstider.
