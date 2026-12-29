// Liefert build/ aus und sendet dabei die Kopfzeilen aus der erzeugten .htaccess.
import { readFileSync } from 'node:fs'
import { createServer } from 'node:http'
import { extname, resolve, sep } from 'node:path'

const root = resolve('build')
const types = { '.html': 'text/html; charset=utf-8', '.css': 'text/css', '.js': 'text/javascript', '.webp': 'image/webp', '.woff2': 'font/woff2', '.pdf': 'application/pdf' }
const headers = [...readFileSync(`${root}/beispiel/.htaccess`, 'utf8').matchAll(/Header always set (\S+) "([^"]+)"/g)]

createServer((request, response) => {
	const path = new URL(request.url, 'http://localhost').pathname.replace(/\/$/, '/index.html')
	const file = resolve(root, '.' + path)
	try {
		if (!file.startsWith(root + sep)) {
			throw new Error('außerhalb')
		}
		const content = readFileSync(file)
		headers.forEach(([, name, value]) => response.setHeader(name, value))
		response.setHeader('Content-Type', types[extname(file)] ?? 'application/octet-stream')
		response.end(content)
	} catch {
		response.writeHead(404).end()
	}
}).listen(4173, '127.0.0.1')
