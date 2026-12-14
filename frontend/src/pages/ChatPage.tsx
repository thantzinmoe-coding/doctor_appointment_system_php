import { useEffect, useRef, useState, type FormEvent } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { MessageCircle, Send } from 'lucide-react';
import { apiFetch } from '../lib/apiClient';
import { useAuth } from '../features/auth/AuthContext';
import { useI18n } from '../i18n/I18nContext';
import { useToast } from '../components/ToastProvider';
import type { ChatMessage } from '../types/api';

const CHAT_ALIAS_KEY = 'das_chat_username';

export function ChatPage() {
  const { t } = useI18n();
  const { user } = useAuth();
  const { notify } = useToast();
  const queryClient = useQueryClient();

  const [username, setUsername] = useState(
    () => user?.name || localStorage.getItem(CHAT_ALIAS_KEY) || ''
  );

  useEffect(() => {
    if (!username && user?.name) {
      setUsername(user.name);
    }
  }, [user?.name, username]);
  const [message, setMessage] = useState('');
  const [sending, setSending] = useState(false);
  const feedRef = useRef<HTMLDivElement>(null);

  const { data, isLoading } = useQuery({
    queryKey: ['chat-messages'],
    queryFn: () =>
      apiFetch<{ status: string; messages: ChatMessage[] }>('/api/chat/messages', {
        skipAuth: true,
      }),
    refetchInterval: 3000,
  });

  useEffect(() => {
    const el = feedRef.current;
    if (!el) return;
    el.scrollTop = el.scrollHeight;
  }, [data?.messages?.length]);

  const handleSend = async (e: FormEvent) => {
    e.preventDefault();
    const cleanUser = username.trim();
    const cleanMsg = message.trim();
    if (!cleanUser || !cleanMsg) return;

    localStorage.setItem(CHAT_ALIAS_KEY, cleanUser);
    setSending(true);
    try {
      await apiFetch('/api/chat/messages', {
        method: 'POST',
        body: { username: cleanUser, message: cleanMsg },
        skipAuth: true,
      });
      setMessage('');
      await queryClient.invalidateQueries({ queryKey: ['chat-messages'] });
    } catch (err) {
      notify(err instanceof Error ? err.message : 'Failed to send message.', 'error');
    } finally {
      setSending(false);
    }
  };

  const messages = data?.messages ?? [];

  return (
    <div className="max-w-4xl mx-auto px-4 sm:px-6 py-10 space-y-6">
      <div className="flex items-center gap-3">
        <div className="w-11 h-11 rounded-2xl bg-teal-600 text-white flex items-center justify-center">
          <MessageCircle className="w-6 h-6" />
        </div>
        <div>
          <h1 className="text-2xl font-extrabold text-slate-900">{t('nav_chat')}</h1>
          <p className="text-xs text-slate-500">Live patient & healthcare community support</p>
        </div>
      </div>

      <div className="das-card overflow-hidden flex flex-col h-[540px]">
        <div ref={feedRef} className="flex-1 overflow-y-auto p-5 space-y-3 bg-slate-50/70">
          {isLoading ? (
            <p className="text-sm text-slate-400 text-center py-10">Loading messages...</p>
          ) : messages.length === 0 ? (
            <div className="text-center py-16 space-y-2 text-slate-400">
              <MessageCircle className="w-10 h-10 mx-auto opacity-50" />
              <p className="text-sm">No messages yet. Start the conversation below.</p>
            </div>
          ) : (
            messages.map((m) => {
              const isOwn = username.trim() !== '' && m.username === username.trim();
              return (
                <div
                  key={m.id}
                  className={`flex flex-col ${isOwn ? 'items-end' : 'items-start'}`}
                >
                  <div
                    className={`max-w-[80%] rounded-2xl px-4 py-2.5 text-sm shadow-xs ${
                      isOwn
                        ? 'bg-teal-600 text-white rounded-br-xs'
                        : 'bg-white border border-slate-200 text-slate-800 rounded-bl-xs'
                    }`}
                  >
                    <div
                      className={`text-[11px] font-bold mb-0.5 ${
                        isOwn ? 'text-teal-100' : 'text-teal-700'
                      }`}
                    >
                      {m.username}
                    </div>
                    <p className="whitespace-pre-wrap break-words">{m.message}</p>
                  </div>
                </div>
              );
            })
          )}
        </div>

        <form onSubmit={handleSend} className="p-4 bg-white border-t border-slate-200 flex flex-col sm:flex-row gap-2.5">
          <input
            type="text"
            required
            value={username}
            onChange={(e) => setUsername(e.target.value)}
            placeholder="Your name"
            className="das-input sm:w-44 shrink-0"
          />
          <input
            type="text"
            required
            value={message}
            onChange={(e) => setMessage(e.target.value)}
            placeholder="Type a message..."
            className="das-input flex-1"
          />
          <button type="submit" disabled={sending} className="das-btn-primary shrink-0">
            <Send className="w-4 h-4" />
            <span>{sending ? 'Sending...' : 'Send'}</span>
          </button>
        </form>
      </div>
    </div>
  );
}
