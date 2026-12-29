<template>
	<details class="guide">
		<summary>Anleitung: So bekommst du die drei Angaben</summary>
		<p>Das dauert etwa eine halbe Stunde und ist nur einmal nötig. Meta ändert seine Seiten öfter. Heißt ein Knopf etwas anders, nimm den, der am besten passt.</p>

		<h4>Das brauchst du</h4>
		<ul>
			<li>Ein Facebook-Konto, das die Facebook-Seite des Vereins verwaltet.</li>
			<li>Für Instagram: Das Konto des Vereins ist ein professionelles Konto (Business oder Creator) und mit der Facebook-Seite verknüpft. Beides stellst du in den Einstellungen von Instagram und der Facebook-Seite ein.</li>
		</ul>

		<h4>1. App bei Meta anlegen</h4>
		<ol>
			<li>
				Öffne <GuideLink href="https://developers.facebook.com/apps/creation/" /> und melde dich mit diesem Facebook-Konto an. Beim ersten Mal musst du dich als Entwickler registrieren. Lies die Bedingungen von Meta und entscheide selbst, ob du zustimmst.
			</li>
			<li>Gib der App einen Namen, zum Beispiel „Vereinswebseite“, und deine E-Mail-Adresse. Weiter mit „Next“.</li>
			<li>Wähle als „Use cases“ diese beiden: „Manage everything on your Page“ und „Manage messaging &amp; content on Instagram“.</li>
			<li>Bei „Business“ wähle „I don’t want to connect a business portfolio yet“.</li>
			<li>Klicke weiter bis „Go to dashboard“.</li>
		</ol>

		<h4>2. Berechtigungen hinzufügen</h4>
		<ol>
			<li>Öffne im Dashboard „Use cases“ und bei „Manage everything on your Page“ den Knopf „Customize“. Füge mit „Add“ hinzu: <code>pages_read_engagement</code> und <code>pages_read_user_content</code>.</li>
			<li>Öffne ebenso den Use case für Instagram, wähle „API setup with Facebook Login“ und füge <code>instagram_basic</code> hinzu.</li>
		</ol>
		<p>Die App darf nur lesen. Berechtigungen zum Schreiben, Löschen oder für Nachrichten brauchst du hier nicht auszuwählen.</p>

		<h4>3. App-ID und App-Geheimcode kopieren</h4>
		<ol>
			<li>Öffne links „App settings“ → „Basic“.</li>
			<li>Kopiere „App ID“ und „App secret“ (mit „Show“ sichtbar machen) unten in die Felder.</li>
		</ol>

		<h4>4. Zugriffsschlüssel erzeugen</h4>
		<ol>
			<li>Öffne den <GuideLink href="https://developers.facebook.com/tools/explorer/" text="Graph API Explorer" />.</li>
			<li>Wähle rechts oben bei „Meta App“ deine neue App.</li>
			<li>Wähle bei „User or Page“ den Eintrag für einen User-Schlüssel („Get User Access Token“).</li>
			<li>
				Wähle bei „Permissions“ genau diese vier:
				<code>pages_show_list</code>, <code>pages_read_engagement</code>, <code>pages_read_user_content</code>, <code>instagram_basic</code>.
				Findet die App später keine Seite, nimm zusätzlich <code>business_management</code> dazu.
			</li>
			<li>Klicke auf „Generate Access Token“ und melde dich an. Wähle dabei die Facebook-Seite und das Instagram-Konto des Vereins aus.</li>
			<li>Kopiere den Schlüssel unten ins Feld „Zugriffsschlüssel“ und klicke gleich auf „Verbinden“. Er gilt nur ein bis zwei Stunden.</li>
		</ol>

		<h4>Gut zu wissen</h4>
		<ul>
			<li>Schicke App-Geheimcode und Zugriffsschlüssel nie per E-Mail oder Chat.</li>
			<li>Die App bei Meta bleibt im Entwicklungsmodus. Eine Prüfung durch Meta („App Review“) ist nicht nötig, solange nur eure eigene Seite gelesen wird.</li>
			<li>Aus dem Schlüssel macht die Nextcloud einen dauerhaften, nur für diese Seite. Er wird ungültig, wenn du dein Facebook-Passwort änderst oder die Seite nicht mehr verwaltest. Dann kommt eine E-Mail und du wiederholst Teil 3 und 4.</li>
		</ul>
	</details>
</template>

<script setup>
import GuideLink from './GuideLink.vue'
</script>

<style scoped>
.guide { padding: 12px 16px; border: 1px solid var(--color-border); border-radius: var(--border-radius-large); }
.guide summary { font-weight: bold; cursor: pointer; }
.guide h4 { margin: 16px 0 4px; font-weight: bold; }
.guide p { margin-top: 8px; }
.guide ol { padding-inline-start: 24px; list-style: decimal; }
.guide ul { padding-inline-start: 24px; list-style: disc; }
.guide li { margin: 4px 0; }
.guide code { padding: 1px 4px; border-radius: 4px; background: var(--color-background-dark); overflow-wrap: anywhere; user-select: all; }
</style>
