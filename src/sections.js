import {
	mdiAccountGroupOutline,
	mdiAccountMusicOutline,
	mdiBellAlertOutline,
	mdiCalendarMonthOutline,
	mdiCalendarSyncOutline,
	mdiChartBar,
	mdiCloudUploadOutline,
	mdiHandWaveOutline,
	mdiHeartPulse,
	mdiMusicNoteOutline,
	mdiNewspaperVariantOutline,
	mdiPaletteOutline,
	mdiPanoramaOutline,
	mdiPartyPopper,
	mdiScaleBalance,
	mdiSchoolOutline,
	mdiShareVariantOutline,
	mdiSubtitlesOutline,
	mdiSwapVertical,
} from '@mdi/js'

/**
 * Bereiche in der Reihenfolge der Webseite mit ihren Feldern.
 * Prüfung und Grenzen liegen auf dem Server in lib/Content/ContentSchema.php.
 */
const WEEKDAYS = ['Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag', 'Sonntag']

/**
 * @param {string} date Datum als JJJJ-MM-TT oder leer
 * @return {boolean} ob der Tag in Deutschland vorbei ist, wie in lib/Generator/SiteGenerator.php
 */
export const isPast = (date) => date !== '' && date < new Date().toLocaleDateString('sv-SE', { timeZone: 'Europe/Berlin' })

const TARGET = 'E-Mail-Adresse oder Adresse mit https://'

const rehearsals = {
	key: 'rehearsals',
	type: 'rows',
	label: 'Probenzeiten',
	add: 'Probenzeit hinzufügen',
	max: 14,
	empty: { weekday: 1, start: '19:00', end: '21:00' },
	fields: [
		{ key: 'weekday', type: 'choice', label: 'Wochentag', options: WEEKDAYS.map((label, index) => ({ value: index + 1, label })) },
		{ key: 'start', type: 'time', label: 'Beginn' },
		{ key: 'end', type: 'time', label: 'Ende' },
	],
}

export const sections = [
	{
		id: 'general',
		icon: mdiPaletteOutline,
		name: 'Allgemein',
		anchor: 'start',
		fields: [
			{ key: 'name', label: 'Vereinsname' },
			{ key: 'logo', type: 'photo', label: 'Logo', hint: 'Ohne Beschreibung wird der Vereinsname vorgelesen.' },
			{ key: 'favicon', type: 'photo', decorative: true, label: 'Favicon', hint: 'Kleines Symbol im Browser-Tab und auf dem Startbildschirm des Handys. Am besten ein einfaches, quadratisches PNG mit mindestens 192 Bildpunkten. Du siehst es erst nach dem Veröffentlichen, nicht in der Vorschau.' },
			{ key: 'accentColor', type: 'color', label: 'Akzentfarbe', hint: 'Weiße Schrift muss darauf gut lesbar sein.' },
			{ key: 'description', type: 'textarea', label: 'Kurzbeschreibung für Suchmaschinen', hint: 'Ein bis zwei Sätze. Sie erscheinen zum Beispiel in der Google-Suche.' },
		],
	},
	{
		id: 'hero',
		icon: mdiPanoramaOutline,
		name: 'Startbild',
		anchor: 'start',
		fields: [
			{ key: 'photo', type: 'photo', label: 'Startbild', hint: 'Am besten ein breites Foto mit mindestens 1920 Bildpunkten.' },
			{ key: 'focusX', type: 'range', label: 'Bildausschnitt von links nach rechts' },
			{ key: 'focusY', type: 'range', label: 'Bildausschnitt von oben nach unten', hint: 'Dieser Teil des Bildes bleibt auch auf schmalen Geräten sichtbar.' },
		],
	},
	{
		id: 'welcome',
		icon: mdiHandWaveOutline,
		name: 'Willkommen',
		anchor: 'start',
		fields: [
			{ key: 'title', label: 'Überschrift', hint: 'Ohne Überschrift steht hier der Vereinsname.' },
			{ key: 'text', type: 'html', label: 'Text' },
		],
	},
	{
		id: 'highlight',
		icon: mdiPartyPopper,
		name: 'Große Veranstaltungen',
		anchor: 'start',
		note: 'Erscheinen in dieser Reihenfolge, sobald Titel und Datum eingetragen sind. Am Tag nach dem Termin wird eine Veranstaltung auf der Webseite von selbst ausgeblendet. Hier bleibt sie erhalten.',
		fields: [{
			key: 'carousel',
			type: 'toggle',
			label: 'Als Karussell zeigen',
			hint: 'Ab zwei Veranstaltungen steht immer nur eine da, zum Weiterblättern. Sonst stehen alle untereinander.',
		}, {
			key: 'items',
			type: 'rows',
			label: 'Veranstaltungen',
			add: 'Veranstaltung hinzufügen',
			max: 20,
			/**
			 * Einträge lassen sich zuklappen
			 *
			 * @param {{title: string, date: string, enabled: boolean}} row Eintrag
			 * @return {string} Beschriftung
			 */
			title: ({ title, date, enabled }) => [
				title.trim() || 'Neue Veranstaltung',
				date && new Date(`${date}T00:00`).toLocaleDateString('de-DE'),
				!enabled ? 'ausgeblendet' : isPast(date) && 'abgelaufen',
			].filter(Boolean).join(', '),
			/**
			 * @param {{date: string}} row Eintrag
			 * @return {string|false} Hinweis im aufgeklappten Eintrag
			 */
			note: ({ date }) => isPast(date) && 'Abgelaufen und deshalb nicht mehr auf der Webseite. Mit einem neuen Datum erscheint sie wieder.',
			empty: { enabled: true, photo: 0, photoTarget: '', title: '', date: '', time: '19:00', text: '', location: '', buttonLabel: '', buttonTarget: '' },
			fields: [
				{ key: 'enabled', type: 'toggle', label: 'Auf der Webseite zeigen' },
				{ key: 'title', label: 'Titel' },
				{ key: 'date', type: 'date', label: 'Datum' },
				{ key: 'time', type: 'time', label: 'Uhrzeit' },
				{ key: 'photo', type: 'photo', label: 'Bild' },
				{ key: 'photoTarget', label: 'Link auf dem Bild', hint: `${TARGET}. Leer lassen, wenn das Bild nicht anklickbar sein soll.` },
				{ key: 'text', type: 'html', label: 'Text' },
				{ key: 'location', label: 'Ort' },
				{ key: 'buttonLabel', label: 'Knopftext', hint: 'Zum Beispiel: Karten bestellen' },
				{ key: 'buttonTarget', label: 'Ziel des Knopfs', hint: TARGET },
			],
		}],
	},
	{
		id: 'events',
		icon: mdiCalendarMonthOutline,
		name: 'Termine',
		anchor: 'termine',
		note: 'Termine werden im Nextcloud-Kalender gepflegt, nicht hier. Veröffentlicht werden nur Titel, Zeit und Ort. Private Termine erscheinen nicht.',
		fields: [],
	},
	{
		id: 'news',
		icon: mdiNewspaperVariantOutline,
		name: 'Neues (Social Media)',
		anchor: 'neues',
		note: 'Beiträge kommen alle vier Stunden von selbst aus den Netzwerken. Neue stehen oben. Beiträge ohne Bild erscheinen nicht. Was du hier änderst, gilt auf der Webseite, sobald du veröffentlichst.',
		fields: [
			{ key: 'instagram', type: 'toggle', label: 'Instagram zeigen' },
			{ key: 'facebook', type: 'toggle', label: 'Facebook zeigen' },
			{ key: 'youtube', type: 'toggle', label: 'YouTube zeigen' },
		],
	},
	{
		id: 'orchestra',
		icon: mdiAccountMusicOutline,
		name: 'Orchester',
		anchor: 'orchester',
		note: 'Die Galerie zeigt alle Fotos aus dem Unterordner „Orchester“, sortiert nach Dateiname, höchstens 24.',
		fields: [
			{ key: 'photo', type: 'photo', label: 'Bild', hint: 'Steht neben dem Text und wird am Computer seitlich beschnitten. Am besten ein Foto mit dem Wichtigsten in der Mitte.' },
			{ key: 'text', type: 'html', label: 'Text' },
			rehearsals,
			{ key: 'rehearsalNote', label: 'Hinweis zu den Proben', hint: 'Zum Beispiel der Ort' },
			{ key: 'repertoire', type: 'list', label: 'Repertoire', item: 'Musikrichtung', add: 'Musikrichtung hinzufügen', max: 40 },
			{ key: 'frontName', label: 'Besetzung vorne', hint: 'Name in der Mehrzahl, zum Beispiel: Akkordeonstimmen' },
			{ key: 'frontCount', type: 'number', label: 'Anzahl der Stimmen vorne', min: 0, max: 12 },
			{ key: 'groups', type: 'list', label: 'Besetzung hinten', hint: 'Von links nach rechts', item: 'Gruppe', add: 'Gruppe hinzufügen', max: 12 },
		],
	},
	{
		id: 'trialCourse',
		icon: mdiMusicNoteOutline,
		name: 'Schnupperkurs',
		anchor: 'schueler',
		note: 'Ohne Überschrift entfällt dieser Bereich auf der Webseite.',
		fields: [
			{ key: 'title', label: 'Überschrift' },
			{ key: 'photo', type: 'photo', label: 'Bild' },
			{ key: 'text', type: 'html', label: 'Text' },
			{
				key: 'buttons',
				type: 'rows',
				label: 'Knöpfe',
				add: 'Knopf hinzufügen',
				max: 2,
				empty: { label: '', target: '' },
				fields: [{ key: 'label', label: 'Beschriftung' }, { key: 'target', label: 'Ziel', hint: TARGET }],
			},
		],
	},
	{
		id: 'students',
		icon: mdiSchoolOutline,
		name: 'Schüler',
		anchor: 'schueler',
		note: 'Die Galerie zeigt alle Fotos aus dem Unterordner „Schüler“, sortiert nach Dateiname, höchstens 24.',
		fields: [
			{ key: 'text', type: 'html', label: 'Text' },
			rehearsals,
			{ key: 'rehearsalNote', label: 'Hinweis zu den Proben', hint: 'Zum Beispiel: Nicht in den Schulferien' },
			{
				key: 'stages',
				type: 'rows',
				label: 'Der Weg ins Orchester',
				add: 'Stufe hinzufügen',
				max: 8,
				empty: { title: '', text: '' },
				fields: [{ key: 'title', label: 'Stufe' }, { key: 'text', label: 'Kurze Erklärung' }],
			},
		],
	},
	{
		id: 'club',
		icon: mdiAccountGroupOutline,
		name: 'Verein',
		anchor: 'verein',
		note: 'PDFs aus dem Unterordner „Dokumente“ erscheinen hier von selbst zum Herunterladen. Die Beschriftung entsteht aus dem Dateinamen. Höchstens 20 mit je 10 MB.',
		fields: [
			{
				key: 'timeline',
				type: 'rows',
				label: 'Zeitleiste',
				hint: 'Empfohlen sind drei Stationen.',
				add: 'Station hinzufügen',
				max: 12,
				empty: { year: '', text: '' },
				fields: [{ key: 'year', label: 'Jahr' }, { key: 'text', type: 'textarea', label: 'Was ist passiert?' }],
			},
			{ key: 'history', type: 'html', label: 'Ganze Geschichte' },
			{ key: 'email', label: 'E-Mail-Adresse' },
			{ key: 'address', type: 'textarea', label: 'Anschrift' },
			{ key: 'partnerPhoto', type: 'photo', label: 'Logo eines Partners' },
			{ key: 'partnerUrl', label: 'Webseite des Partners', hint: 'Adresse mit https://' },
		],
	},
	{
		id: 'legal',
		icon: mdiScaleBalance,
		name: 'Rechtliches',
		anchor: 'impressum',
		fields: [
			{ key: 'imprint', type: 'html', label: 'Impressum' },
			{ key: 'privacy', type: 'html', label: 'Datenschutz' },
		],
	},
	{ id: 'photos', icon: mdiSubtitlesOutline, name: 'Bildbeschreibungen', anchor: 'orchester', fields: [] },
	{
		id: 'statistics',
		icon: mdiChartBar,
		name: 'Statistik',
		anchor: 'start',
		note: 'Zählt ohne Cookies und ohne gespeicherte IP-Adressen. Der Webspace braucht dafür PHP. Ergänze die Datenschutzerklärung, bevor du die Zählung einschaltest.',
		fields: [{ key: 'enabled', type: 'toggle', label: 'Besucher zählen' }],
	},
	{ id: 'status', icon: mdiHeartPulse, name: 'Status', anchor: 'start', fields: [] },
]

/** Einstellungen haben eigene Formulare und gehören nicht zum Entwurf */
export const settingsSections = [
	{ id: 'sources', icon: mdiCalendarSyncOutline, name: 'Kalender und Fotos', anchor: 'start', fields: [] },
	{ id: 'target', icon: mdiCloudUploadOutline, name: 'Webspace', anchor: 'start', fields: [] },
	{ id: 'networks', icon: mdiShareVariantOutline, name: 'Netzwerke', anchor: 'start', fields: [] },
	{ id: 'alerts', icon: mdiBellAlertOutline, name: 'Störungen', anchor: 'start', fields: [] },
	{ id: 'transfer', icon: mdiSwapVertical, name: 'Import und Export', anchor: 'start', fields: [] },
]
