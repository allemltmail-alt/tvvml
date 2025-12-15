import http from 'node:http';
import process from 'node:process';

import 'dotenv/config';
import { WebSocketServer } from 'ws';

const port = Number(process.env.PORT || 6001);

const server = http.createServer((req, res) => {
  if (req.url === '/health') {
    res.writeHead(200, { 'content-type': 'application/json' });
    res.end(JSON.stringify({ ok: true }));
    return;
  }

  res.writeHead(404);
  res.end();
});

const wss = new WebSocketServer({ server, path: '/ws' });

wss.on('connection', (socket) => {
  socket.send(
    JSON.stringify({
      type: 'welcome',
      message: 'Connected to Grand Palace realtime server',
    }),
  );

  socket.on('message', (data) => {
    const message = data.toString();

    // Simple broadcast; replace with domain-specific events later.
    for (const client of wss.clients) {
      if (client.readyState === client.OPEN) {
        client.send(
          JSON.stringify({
            type: 'broadcast',
            message,
          }),
        );
      }
    }
  });
});

server.listen(port, '0.0.0.0', () => {
  // eslint-disable-next-line no-console
  console.log(`Realtime WS server listening on :${port} (ws://localhost:${port}/ws)`);
});
