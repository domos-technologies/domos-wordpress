<!-- Centered image -->
<p align="center">
</p>

<div align="center">
  	<img src="resources/images/immocore-logo.svg" alt="immocore Logo" width="300"/>
	<h1><a href="https://immocore.com">immocore</a> WordPress Integration</h1>
</div>

## Funktionen
- Synchronisation von Objekten
- Shortcodes für die Darstellung einer Objektliste und -suche
- Seiten für die Darstellung von Objekten
- Eingebettete Karte

---

1. [Installation](#installation)
2. [Konfiguration der Synchronisation](#konfiguration-der-synchronisation)
3. [Einbettung der Objektsuche/-karte](#einbettung-der-objektsuche-karte)
4. [Überschreiben des Theme-Layouts für Exposés](#%C3%BCberschreiben-des-theme-layouts-f%C3%BCr-expos%C3%A9s)
5. [Zugriff auf Immobiliendaten in WordPress](#zugriff-auf-immobiliendaten-in-wordpress)
    - [Zugriff auf Immobiliendaten via Immocore-ID](#zugriff-auf-immobiliendaten-via-immocore-id)
    - [Zugriff auf Immobiliendaten via WordPress-Post](#zugriff-auf-immobiliendaten-via-wordpress-post)
    - [Zugriff auf übersetzte Immobiliendaten](#zugriff-auf-%C3%BCbersetzte-immobiliendaten)
    - [Mehrere Immobilien finden](#mehrere-immobilien-finden)
    - [Immobilienverwaltungsoperationen (Interne Verwendung)](#immobilienverwaltungsoperationen-interne-verwendung)
6. [Weitere Konfigurationen via WordPress-Filter](#weitere-konfigurationen-via-wordpress-filter)
	- [`domos_primary_shades`](#1-domos_primary_shades)
    - [`domos_gray_shades`](#2-domos_gray_shades)
    - [`domos_is_using_dark_mode`](#3-domos_is_using_dark_mode)
    - [`domos_privacy_policy_url`](#4-domos_privacy_policy_url)
    - [`domos_default_navbar_height`](#5-domos_default_navbar_height)
    - [`domos_lottie_colors`](#6-domos_lottie_colors)
    - [`domos_font_families`](#7-domos_font_families)
    - [`domos_estate_escape_hatch`](#8-domos_estate_escape_hatch)
    - [`domos_frontend_language`](#9-domos_frontend_language)
    - [`domos_should_fallback_to_default_language_expose`](#10-domos_should_fallback_to_default_language_expose)
    - [`domos_reuse_trashed_posts`](#11-domos_reuse_trashed_posts)
    - [`domos_portfolio_escape_hatch`](#12-domos_portfolio_escape_hatch)
    - [Vollständiges Beispiel](#vollst%C3%A4ndiges-beispiel)
7. [Hinweise](#hinweise)


---

## Hinweis zu `domos`-Bezeichnungen

Im Q1 2025 haben wir uns zu "immocore" umbenannt, und wir tauschen die Bezeichnungen in der Dokumentation kontinuierlich aus. Um Backwards-Compatibility zu gewährleisten, behalten wir die Bezeichnungen im PHP-Code aber vorerst bei.

## Installation

1. Lade das Plugin in das Verzeichnis `/wp-content/plugins/` hoch
2. Aktiviere das Plugin "domos Core" im Menü 'Plugins' in WordPress
3. Konfiguriere das Plugin im Menü 'domos', indem du die URL zu deiner immocore-Instanz angibst
4. Füge den Shortcode `[domos-portfolio]` in eine Seite ein, um die Objektliste mit Suche, Filtern und Karte anzuzeigen (siehe [Einbettung der Objektsuche/-karte](#einbettung-der-objektsuche-karte))
5. Syncronisiere die Objekte im Menü 'domos'
6. Fertig! Die Objekte werden nun regelmäßig synchronisiert

---

## Konfiguration der Synchronisation

Um die Objekte zu synchronisieren, musst du die URL deiner immocore-Instanz angeben. Dies kannst du in den Einstellungen des Plugins machen.

| Einstellung                                                 | Wert                                                                                                                     |
|:-----------------------------------------------------------:|--------------------------------------------------------------------------------------------------------------------------|
| ![Einstellungen](resources/images/docs/immocore-menu-item.png) | Die domos Einstellungen findest du im WordPress-Admin-Bereich unten im Menü 'domos'.                                     |
| ![Einstellungen](resources/images/docs/settings-2.png)      | Du kannst die URL deiner immocore-Instanz hier angeben.                                                                     |
| ![Einstellungen](resources/images/docs/settings-3.png)      | Nach dem Speichern wird die Verbindung zu deiner immocore-Instanz hergestellt und gespeichert.                              |
| ![Einstellungen](resources/images/docs/settings-6.png)      | Du kannst außerdem weitere Sprachen konfigurieren, die synchronisiert werden sollen. So kannst du übersetzte auch Inahlte & Exposés auf deiner Website anzeigen. |
| ![Einstellungen](resources/images/docs/settings-4.png)      | Unter dem Menüpunkt "Sync" kannst du die Objekte nun synchronisieren. Dies erfolgt automatisch jeden Tag um Mitternacht. |
| ![Einstellungen](resources/images/docs/settings-5.png)      | Wenn alles geklappt hat, siehst du, was synchronisiert wurde.                                                            |

---

## Einbettung der Objektsuche/-karte

### Portfolio-Liste (`[domos-portfolio]`, empfohlen)

Der Shortcode `[domos-portfolio]` zeigt die Objektliste der immocore-Seite `/objekte` mit Suche, Ortsvorschlägen, Filtern und Karte. Die Kacheln und die Karte verlinken auf die Exposé-Seiten dieser Website. Die Liste übernimmt die Sprache der Website; mit `[domos-portfolio language="en"]` lässt sie sich festlegen. Ist diese Sprache in den Plugin-Einstellungen synchronisiert, öffnen die Links das Exposé ebenfalls in dieser Sprache (`?domos_language=en`).

Farben und Schrift kommen wie beim Exposé aus den Filtern `domos_primary_shades` und `domos_font_families`. Die Liste liegt in einem Shadow Root, damit die Styles des Themes sie nicht verändern. Bringt das Theme ein eigenes Alpine 3 mit (`window.Alpine`), nutzt das Plugin dieses und startet kein zweites. Das Plugin meldet dort die Bausteine `slider`, `lottie` und `x-lightbox` an, die das Exposé aus immocore braucht. Ein Theme sollte keine eigenen Bausteine mit diesen Namen haben.

Setze den Shortcode nur einmal pro Seite ein: Die Liste speichert ihre Filter in der Adresse der Seite, zwei Listen würden sich die Filter teilen.

Die Liste zeigt Kacheln und Karte nebeneinander und braucht dafür die volle Breite der Seite. Block-Themes setzen den Seiteninhalt in eine schmale Spalte. Setze den Shortcode-Block deshalb in eine Gruppe mit der Ausrichtung „Volle Breite“. Die Seite darf nicht `/objekte/` heißen, denn diese Adresse gehört dem Archiv der Exposés.

#### Eigenes Styling der Portfolio-Liste

Die Liste liegt in einem Shadow DOM, deshalb erreicht das normale CSS des Themes sie nicht. Für eigene Anpassungen tragen die wichtigsten Elemente feste Namen. Sie bleiben über Updates hinweg erhalten. Die übrigen Klassen der Liste (Tailwind) können sich mit jeder Version ändern, nutze deshalb nur diese Namen:

| Name (Klasse und Part) | Element |
|---|---|
| `immocore-portfolio` | die ganze Liste |
| `immocore-portfolio-toolbar` | die Filterleiste oben |
| `immocore-portfolio-field` | Suchfeld und Auswahlfelder |
| `immocore-portfolio-button` | Hauptbuttons (z. B. „Karte“, „Exposé“, „Mehr laden“) |
| `immocore-portfolio-button-secondary` | der Button „Weitere Filter“ |
| `immocore-portfolio-heading` | die Überschrift der Liste |
| `immocore-portfolio-count` | die Anzahl der gefundenen Objekte |
| `immocore-portfolio-map` | die Karte |
| `immocore-portfolio-tile` | eine Objektkachel |
| `immocore-portfolio-tile-image` | das Bild der Kachel |
| `immocore-portfolio-tile-city` | die Stadt über dem Titel |
| `immocore-portfolio-tile-title` | der Titel der Kachel |
| `immocore-portfolio-tile-facts` | die Kennzahlen (Fläche, Miete, Kaufpreis) |
| `immocore-portfolio-badge` | die Plaketten auf dem Bild (freie Flächen, Zum Verkauf, Provisionsfrei) |

Farben und Schrift stellst du besser über [`domos_primary_shades`](#1-domos_primary_shades) und [`domos_font_families`](#7-domos_font_families) ein; das gilt dann auch für das Exposé.

Es gibt zwei Wege, die Liste anzupassen:

**1. `::part()` im CSS des Themes (einfach).** Jedes Element oben trägt seinen Namen auch als `part`-Attribut. Damit lässt es sich direkt aus dem normalen CSS des Themes stylen (z. B. Customizer → „Zusätzliches CSS“ oder Child-Theme), ohne PHP:

```css
.domos-portfolio::part(immocore-portfolio-tile) {
    /* Eckige Kacheln ohne Schatten */
    border-radius: 0;
    box-shadow: none;
}

.domos-portfolio::part(immocore-portfolio-button):hover {
    background: black;
}
```

`::part()` erreicht nur das benannte Element selbst, nicht seine Kinder: `::part(immocore-portfolio-tile) h3` funktioniert nicht. Für den Titel nimmst du deshalb `::part(immocore-portfolio-tile-title)`.

**2. Die Action [`domos_portfolio_escape_hatch`](#12-domos_portfolio_escape_hatch) (flexibel).** Sie fügt eigene `<style>`- und `<script>`-Tags innerhalb des Shadow DOMs ein. Dort funktioniert jeder CSS-Selektor; nutze die Namen oben als Klassen (`.immocore-portfolio-tile h3`).

### Einfache Objektliste (`[domos-list]`, veraltet)

> [!WARNING]
> `[domos-list]` ist veraltet und wird in einer zukünftigen Version entfernt. Verwende stattdessen `[domos-portfolio]`.

Der Shortcode `[domos-list]` bettet die einfache Objektsuche/-karte in eine beliebige Seite ein. Er funktioniert vorerst weiter, erhält aber keine neuen Funktionen mehr.

---

## Überschreiben des Theme-Layouts für Exposés
WordPress Post Name: domos_estate
Wenn du ein Theme verwendest, dass ein eigenes Layout für Objekte oder die Standard WordPress-Post-Liste verwendest, kannst du in deinem Theme die Datei `single-domos_estate.php` oder `archive-domos_estate.php` überschreiben.

- `single-domos_estate.php` wird für einzelne Exposés verwendet.
- `archive-domos_estate.php` wird für die Standard WordPress-Post-Liste verwendet.

---

## Zugriff auf Immobiliendaten in WordPress

Die `EstatePost`-Klasse stellt eine Brücke zwischen dem Immobiliendatenschema und WordPress her und ermöglicht es Ihnen, Immobilieninformationen abzurufen und anzuzeigen, die als WordPress-Beiträge gespeichert sind. Dieser Abschnitt erklärt, wie Sie die `EstatePost`-Klasse verwenden, um auf Immobiliendaten in einer WordPress-Umgebung zuzugreifen, wobei der Schwerpunkt auf Aufgaben liegt, die für die Erstellung von Websites relevant sind.

### Zugriff auf Immobiliendaten via Immocore-ID

Um eine Immobilie anhand ihrer externen ID abzurufen:

```php
$externalId = 'immocore-ID'; // Ihre externe ID
$estatePost = \Domos\Core\EstatePost::find($externalId);

if ($estatePost !== null) {
    $estate = $estatePost->data; // Dies ist eine Instanz von SchemaImmo\Estate
    echo "Immobilienname: " . $estate->name;
    echo "Immobilienadresse: " . $estate->address->street . " " . $estate->address->number;
} else {
    echo "Immobilie nicht gefunden";
}
```

### Zugriff auf Immobiliendaten via WordPress-Post

Wenn mit Immobiliendaten in WordPress-Templates gearbeitet werden soll, kann die Methode `EstatePost::fromPost()` verwendet werden, um die Immobiliendaten aus einem `$post` zu erhalten:

```php
global $post;

if ($post->post_type === \Domos\Core\EstatePost::POST_TYPE) {
    $estatePost = \Domos\Core\EstatePost::fromPost($post);
    $estate = $estatePost->data;

    // Jetzt können Sie auf alle Immobiliendaten zugreifen
    echo "<h1>{$estate->name}</h1>";
    echo "<p>Adresse: {$estate->address->street} {$estate->address->number}, {$estate->address->city}</p>";

    if ($estate->media->thumbnail) {
        echo "<img src='{$estate->media->thumbnail->src}' alt='{$estate->media->thumbnail->alt}'>";
    }

    // Merkmale anzeigen
    if (!empty($estate->features)) {
        echo "<h2>Merkmale:</h2><ul>";
        foreach ($estate->features as $feature => $value) {
            echo "<li>{$feature}: {$value}</li>";
        }
        echo "</ul>";
    }

    // Mietflächen anzeigen
    if (!empty($estate->buildings)) {
        foreach ($estate->buildings as $building) {
            echo "<h2>Gebäude: {$building->name}</h2>";
            foreach ($building->rentables as $rentable) {
                echo "<h3>Mietfläche: {$rentable->name}</h3>";
                echo "<p>Fläche: {$rentable->area} qm</p>"; // "sqm" zu "qm" lokalisiert
                echo "<p>Preis: {$rentable->price->base->amount} {$rentable->price->base->currency->value}</p>";
            }
        }
    }
}
```

Dieses Beispiel zeigt, wie auf verschiedene Aspekte der Immobiliendaten in einem WordPress-Template zugegriffen werden kann.

#### Zugriff auf übersetzte Immobiliendaten

Wenn andere Sprachen synchronisiert wurden, kann der `find`- und `fromPost`-Methode eine Sprache übergeben werden, um übersetzte Daten zu erhalten (solange diese vorhanden sind).
Sind sie es nicht, wird die Standardsprache verwendet.

```php
$estatePost = \Domos\Core\EstatePost::find($externalId, language: 'en');
$estatePost = \Domos\Core\EstatePost::fromPost($post, language: 'en');
$estate = $estatePost->data;

// Texte & Exposé sind auf Englisch
```

Wenn die gewünschte Sprache nicht verfügbar ist, wird die Standardsprache verwendet.

> [!NOTE]
> Nicht für jede Sprache gibt es auch zwangsläufig ein `WebExpose`, auch wenn das Objekt selber übersetzt wurde.
> Die Variable `$estate->expose` ist dann `null`.


Um zu prüfen, ob Daten für eine bestimmte Sprache verfügbar sind, kann die `EstatePost::hasLanguage($post_id, $language)`-Methode verwendet werden:

```php
$hasLanguage = \Domos\Core\EstatePost::hasLanguage($post->ID, 'en');
```

### Mehrere Immobilien finden

Um mehrere Immobilien abzurufen, kann die WordPress-Klasse `WP_Query` in Kombination mit `EstatePost::fromPost()` verwendet werden:

```php
$args = array(
    'post_type' => \Domos\Core\EstatePost::POST_TYPE,
    'posts_per_page' => 10,
    // ...
);

$query = new WP_Query($args);

if ($query->have_posts()) {
    while ($query->have_posts()) {
        $query->the_post();
        $estatePost = \Domos\Core\EstatePost::fromPost($query->post);
        $estate = $estatePost->data;

        // Immobilieninformationen anzeigen
        echo "<h2>{$estate->name}</h2>";
        echo "<p>{$estate->address->city}, {$estate->address->country}</p>";
    }
    wp_reset_postdata();
} else {
    echo "Keine Immobilien gefunden";
}
```

Dieses Beispiel zeigt, wie man mehrere Immobilien abfragt und grundlegende Informationen für jede anzeigt.

### Immobilienverwaltungsoperationen (Interne Verwendung)

Die folgenden Operationen sind hauptsächlich für den internen Gebrauch und die Datenverwaltung vorgesehen:

- **Erstellen einer neuen Immobilie**: `EstatePost::create($externalId, $estateData)`
- **Aktualisieren einer bestehenden Immobilie**: `EstatePost::update($externalId, $updatedEstateData)`
- **Löschen einer Immobilie**: `EstatePost::delete($externalId)`
- **Finden nicht mehr benötigter Immobilien**: `EstatePost::findUnneeded($activeIds)`

Diese Methoden sollten mit Vorsicht und typischerweise innerhalb von administrativen Oberflächen oder Hintergrundprozessen verwendet werden, anstatt in öffentlich zugänglichem Website-Code.

Durch die Verwendung der `EstatePost`-Klasse kann das Immobiliendatenschema nahtlos in WordPress integriert werden, was den einfachen Abruf und die Anzeige komplexer Immobilieninformationen auf der WordPress-Site ermöglicht.

---

## Weitere Konfigurationen via WordPress-Filter

### 1. `domos_primary_shades`

Modifiziert die primären Farben, die im Plugin verwendet werden. Verwendet Farb-Paletten im [Tailwind-Format](https://tailwindcss.com/docs/customizing-colors#color-palette-reference).

**Standardwert:** Ein Array von Farbcodes für die Schattierungen 50 bis 950.

**Anwendung:**
```php
add_filter('domos_primary_shades', fn () => [
    '50' => '#f4f7fb',
    '100' => '#e9eff7',
    '200' => '#c7d7ec',
    '300' => '#a5bee1',
    '400' => '#628eca',
    '500' => '#1e5db3',
    '600' => '#1b54a1',
    '700' => '#174686',
    '800' => '#12386b',
    '900' => '#0f2e58',
    '950' => '#091c36',
]);
```

### 2. `domos_gray_shades`

Modifiziert die grauen Farben, die im Plugin verwendet werden. Verwendet Farb-Paletten im [Tailwind-Format](https://tailwindcss.com/docs/customizing-colors#color-palette-reference).

**Standardwert:** Ein Array von Farbcodes für die Schattierungen 50 bis 950.

**Anwendung:**
```php
add_filter('domos_gray_shades', fn () => [
    '50' => '#fafafa',
    '100' => '#f5f5f5',
    '200' => '#e5e5e5',
    '300' => '#d4d4d4',
    '400' => '#a3a3a3',
    '500' => '#737373',
    '600' => '#525252',
    '700' => '#404040',
    '800' => '#262626',
    '900' => '#171717',
    '950' => '#0a0a0a',
]);
```

### 3. `domos_is_using_dark_mode`

Bestimmt, ob das Plugin den Dunkelmodus verwenden soll.

**Standardwert:** `false`

**Anwendung:**
```php
add_filter('domos_is_using_dark_mode', fn () => true);
```

### 4. `domos_privacy_policy_url`

Legt die URL für die Datenschutzrichtlinie fest.

**Standardwert:** `'/datenschutz'`

**Anwendung:**
```php
add_filter('domos_privacy_policy_url', fn () => '/neue-datenschutzrichtlinie');
```

### 5. `domos_default_navbar_height`

Die Kopfbereiche der Exposés können "Full-Height"-Varianten verwenden, welche den Kopfbereich auf die gesamte Höhe des Bildschirms bringen.
Legt die Höhe für die Navigationsleiste fest, damit diese von der "Full-Height" abgezogen werden kann. (HTML-Einheiten wie `px`, `em` oder `rem` möglich).

**Standardwert:** `80px`

**Anwendung:**
```php
add_filter('domos_default_navbar_height', fn () => '100rem');
```

### 6. `domos_lottie_colors`

Modifiziert die Farben, die in den Merkmal-Icons verwendet werden.

![Animiertes Icon](resources/images/docs/animated-icon.png)

**Standardwert:** Ein Array mit 'color1' (primäre Schattierung 900) und 'color2' (primäre Schattierung 500).

**Anwendung:**
```php
add_filter('domos_lottie_colors', fn () => [
    'color1' => '#0f2e58',  // Angepasstes Dunkelblau
    'color2' => '#1e5db3',  // Angepasstes Hellblau
]);
```

### 7. `domos_font_families`

Konfiguriert die Schriftarten, die innerhalb des Exposés verwendet werden sollen.
Akzeptiert ein Array von Schriftarten, die von WordPress verwendet werden.
Es werden automatisch `""` doppelte Anführungszeichen hinzugefügt, außer bei Werten wie `inherit`, `sans-serif`, etc...

> [!NOTE]
> Die Schriftarten müssen selber via normales WordPress CSS importiert werden.
> Dieser Filter legt nur fest, welche Schriftart von den Exposé-Elementen verwendet werden soll.

**Standardwert:** `['sans-serif']`

**Anwendung:**
```php
add_filter('domos_font_families', fn () => ['Roboto Slab', 'serif']);
```


### 8. `domos_estate_escape_hatch`

> [!TIP]
> Dies ist kein Filter via `add_filter()`, sondern eine "Action" via `add_action()`.

Diese Action dient dazu, eigenes CSS und JS innerhalb des Shadow DOM eines Exposés zu platzieren.
Durch die Funktionsweise des Shadow DOM, kann es schwieriger sein, Inhalte innerhalb des Shadow DOMs zu stylen und zu bearbeiten.

Diese Action wird innerhalb des Shadow DOMs ausgeführt, wodurch jeder `<style>` und `<script>` Tag innerhalb des Shadow DOMs funktioniert.

> [!WARNING]
> Wir können nicht garantieren, dass die eigenen Änderungen, die du mit dem Escape Hatch vornehmen kannst, langfristig kompatibel sind.
> Der Escape Hatch ist sehr mächtig, aber es kann sein, dass manch eigenes Styling später nachgebessert werden muss. Das ist der Trade-Off zwischen Flexibilität und Stabilität.

**Anwendung:**

```php
add_action('domos_estate_escape_hatch', function (\SchemaImmo\Estate $estate) {
    echo <<<'HTML'
    <style>
        a {
            /* All links in the expose are now purple. */
            color: purple !important;
        }
    </style>
    <script>
        console.log('Hello World!');
    </script>
    HTML
);
```

### 9. `domos_frontend_language`

Legt die Sprache fest, in der die Exposés und die Portfolio-Liste (`[domos-portfolio]`) gerendert werden sollen.

Hiermit können andere Übersetzungs-Plugins wie WPML oder Polylang integriert werden, indem die aktuelle Sprache aus dem Plugin abgefragt wird.

> [!WARNING]
> Es dürfen nur unterstützte Sprachen über diesen Filter zurückgegeben werden: `de`, `en`, `fr`, `it`, `es`, `nl`, `tr`, `ar`, `ua`, `ja`, `cn`. Achtung: Ukrainisch ist `ua` (nicht `uk`) und Chinesisch `cn` (nicht `zh`). Bei einer anderen Sprache bleibt die Portfolio-Liste leer.


**Standardwert:** `'de'`


**Anwendung:**
```php
add_filter('domos_frontend_language', fn () => 'en');
```

### 10. `domos_should_fallback_to_default_language_expose`

Legt fest, ob die Standardsprache verwendet werden soll, wenn ein Exposé in der gewählten Sprache nicht verfügbar ist.
Wenn diese Funktion `false` zurückgibt, wird stattdessen ein 404-Fehler angezeigt.

**Standardwert:** `true`

**Anwendung:**
```php
add_filter('domos_should_fallback_to_default_language_expose', fn () => false);
```

### 11. `domos_reuse_trashed_posts`

Legt fest, ob Posts im Papierkorb wiederhergestellt werden sollen, statt neue Posts zu erstellen.

Beim Sync wird geschaut, welche Posts mit einer bestimmten immocore ID in den Metadaten gefunden werden kann.
Wenn diese Option aktiviert ist, wird auch im Papierkorb gesucht und die Posts wieder veröffentlicht. Dabei bleiben die WordPress IDs gleich.

Sollte ein veröffentlichter Post und ein Post im Papierkorb die gleiche immocore ID nutzen, dann wird der bereits veröffentlichte Post bevorzugt.

**Standardwert:** `true`

**Anwendung:**
```php
add_filter('domos_reuse_trashed_posts', fn () => false);
```

### 12. `domos_portfolio_escape_hatch`

> [!TIP]
> Dies ist kein Filter via `add_filter()`, sondern eine "Action" via `add_action()`.

Wie [`domos_estate_escape_hatch`](#8-domos_estate_escape_hatch), aber für die Portfolio-Liste (`[domos-portfolio]`). Die Liste liegt in einem Shadow DOM, deshalb erreicht das CSS des Themes sie nicht. Was diese Action ausgibt, landet innerhalb des Shadow DOMs nach den Styles der Liste, sodass eigene `<style>`- und `<script>`-Tags dort wirken.

Welche Klassennamen dafür feststehen, steht unter [Eigenes Styling der Portfolio-Liste](#eigenes-styling-der-portfolio-liste).

> [!WARNING]
> Die Farben und die Schrift stellst du besser über [`domos_primary_shades`](#1-domos_primary_shades) und [`domos_font_families`](#7-domos_font_families) ein; das gilt dann auch für das Exposé.

**Anwendung:**

```php
add_action('domos_portfolio_escape_hatch', function () {
    echo <<<'HTML'
    <style>
        .immocore-portfolio-tile {
            /* Eckige Kacheln ohne Schatten */
            border-radius: 0;
            box-shadow: none;
        }

        .immocore-portfolio-tile-title {
            font-size: 1.25rem;
        }
    </style>
    HTML;
});
```

### Vollständiges Beispiel

Hier ist ein vollständiges Beispiel, das zeigt, wie alle Filter zusammen verwendet werden können:

```php
<?php
// immocore Plugin Filter anpassen

// Primäre Schattierungen modifizieren
add_filter('domos_primary_shades', fn () => [
    '50' => '#f4f7fb',
    '100' => '#e9eff7',
    '200' => '#c7d7ec',
    '300' => '#a5bee1',
    '400' => '#628eca',
    '500' => '#1e5db3',
    '600' => '#1b54a1',
    '700' => '#174686',
    '800' => '#12386b',
    '900' => '#0f2e58',
    '950' => '#091c36',
]);

// Graue Schattierungen modifizieren
add_filter('domos_gray_shades', fn () => [
    '50' => '#fafafa',
    '100' => '#f5f5f5',
    '200' => '#e5e5e5',
    '300' => '#d4d4d4',
    '400' => '#a3a3a3',
    '500' => '#737373',
    '600' => '#525252',
    '700' => '#404040',
    '800' => '#262626',
    '900' => '#171717',
    '950' => '#0a0a0a',
]);

// Dunkelmodus aktivieren
add_filter('domos_is_using_dark_mode', fn () => true);

// Benutzerdefinierte Datenschutzrichtlinien-URL festlegen
add_filter('domos_privacy_policy_url', fn () => '/benutzerdefinierte-datenschutzrichtlinie');

// Benutzerdefinierte Navbar-Höhe festlegen
add_filter('domos_default_navbar_height', fn () => '90px');

// Lottie-Farben anpassen
add_filter('domos_lottie_colors', fn () => [
    'color1' => '#0f2e58',
    'color2' => '#1e5db3',
]);

// Lightbox-Funktion aktivieren
add_filter('domos_lightbox_enabled', fn () => true);

add_action('domos_estate_escape_hatch', function (\SchemaImmo\Estate $estate) {
    echo <<<'HTML'
    <style>
        a {
            /* All links in the expose are now purple. */
            color: purple !important;
        }
    </style>
    <script>
        console.log('Hello World!');
    </script>
    HTML
);
```

Dieses Beispiel zeigt, wie alle verfügbaren Filter verwendet werden können, um das Verhalten und Aussehen des immocore Plugins anzupassen.


### Hinweise

- Alle Filter sollten vor der Initialisierung des immocore Plugins hinzugefügt werden, z.B. in `functions.php` oder einem eigenen Plugin.
- Bei der Modifizierung von Farbarrays stellen Sie bitte sicher, dass Sie die gleiche Struktur (50 bis 950) beibehalten, um Fehler zu vermeiden. Für inspiration kannst du dir die [Tailwind-Palette](https://tailwindcss.com/docs/customizing-colors#color-palette-reference) anschauen.
- Dieses Plugin benötigt eine WordPress-Installation mit mindestens PHP 8.2. Ältere PHP-Versionen werden nicht mehr unterstützt.

---

## LiteSpeed-Server beenden Hintergrundprozesse

Auf Servern mit LiteSpeed (LSWS/LSAPI, zum Beispiel Hostinger) beendet der Webserver einen PHP-Prozess,
sobald die Verbindung geschlossen wird, über die er gestartet wurde. Der Sync startet seine
Hintergrund-Worker genau so - mit einer nicht blockierenden Anfrage an `admin-ajax.php` - und wird deshalb
nach wenigen Sekunden abgebrochen. Das Plugin kann das nicht erkennen: es gibt **keinen** PHP-Fehler,
keinen fehlgeschlagenen Datensatz, keinen neuen Worker-Aufruf. Der Lauf bleibt einfach bei
"Synchronisiert... (n/gesamt)" stehen und bewegt sich nicht mehr.

Der Admin-Bereich zeigt in diesem Fall einen Hinweis an. Abhilfe schafft die LiteSpeed-Anweisung
`noabort`. Sie muss für `admin-ajax.php` (die Worker) **und** `wp-cron.php` (den Healthcheck) gelten - in der
`.htaccess` im WordPress-Hauptverzeichnis, **oberhalb** des WordPress-Blocks:

```apache
<IfModule LiteSpeed>
    RewriteEngine On
    RewriteRule (wp-cron|admin-ajax)\.php$ - [E=noabort:1]
</IfModule>
```

Wichtig:

- Die Anweisung **nicht** für alle Anfragen setzen (`.*`). LiteSpeed weist ausdrücklich darauf hin, dass eine
  Website, die in Ressourcen-Limits läuft, dadurch komplett hängen bleiben kann. Je enger der Pfad, desto besser.
- `ignore_user_abort(true)` hilft unter LiteSpeed **nicht** - LiteSpeed wertet diese PHP-Einstellung nicht aus.
- `noconntimeout` ist hier nicht nötig: es würde die Verbindung offen halten, die der Sync absichtlich sofort
  schließt.
- Nachweis: nicht im PHP-Log, sondern im **LiteSpeed-Fehlerprotokoll** (im Hosting-Panel oft unter
  Logs/Error Log). Dort darf für die Sync-Requests keine Zeile `Abort request processing ... kill: 1` mehr
  auftauchen. Startet man danach einen Sync, läuft er durch.
- Alternativ kann die Anweisung auch der Hoster setzen (LiteSpeed: "External Application Abort: No Abort").
  Das gilt dann für alle Websites des Servers.

Das Plugin erkennt die Anweisung selbst: der Worker merkt sich, was er vorgefunden hat, und der Hinweis im
Admin-Bereich verschwindet, sobald `noabort` dort ankommt.

---

## Development

```bash
composer install          # installs phpunit too, it is a require-dev dependency
composer test             # or: bun run test, vendor/bin/phpunit
composer lint             # pint
bun run build             # compiles public/css + public/js + dist from resources/
bun run package           # builds domos-core.zip for distribution
```

### Tests

The suite in `tests/Unit` runs the plugin's own logic against the WordPress
doubles in `tests/Support`. There is no WordPress install, database or network
involved, so it runs anywhere and takes milliseconds. It covers the option
names, the sync run record, the work list `SyncManager` builds, the language
handling in `EstatePost::update()`, the sync API routes and the release build
filter.

Behaviour that only a real WordPress can show - post writes, `WP_Query`, the
background worker's loopback request, the admin screens - is not faked there.
Those paths are verified against a live install during development. Both sync
failures found so far came from that gap, so it is worth re-checking by hand
after touching the sync:

1. Admin screen "immocore" -> Save on the API settings tab.
2. "Jetzt synchronisieren" -> progress should move off `0/<total>` within seconds.
3. Rename an estate in immocore, sync again, and confirm the WordPress title
   and the city/usages filter options actually changed.

### Release build

`bun run package` rsyncs the repository into `./plugin/domos-core` filtered by
`.distignore`, runs `composer install --no-dev` in that copy and zips it. The
`vendor/` directory is deliberately not copied from the working tree: it holds
phpunit and pint, and its generated autoloader requires their files on every
request, so a naive copy followed by an exclusion either exposes that tooling
over HTTP or fatals on load. `tests/Unit/PackagingTest.php` fails if the filter
list or the build step stops keeping test and development tooling out of the
archive.

