// ============================================
// MCBÜ İnovasyon Atölyesi — Kurumsal Chatbot Widget
// ============================================
(function () {
  const html = `
    <div id="mcbu-chat-btn" title="MCBÜ Kurumsal Asistan">
        <div class="chat-btn-inner">
            <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" fill="currentColor" viewBox="0 0 24 24">
                <path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm0 14H5.17L4 17.17V4h16v12z"/>
                <path d="M7 9h2v2H7zm4 0h2v2h-2zm4 0h2v2h-2z"/>
            </svg>
        </div>
        <div class="chat-btn-pulse"></div>
    </div>

    <div id="mcbu-chat-window">
        <div id="mcbu-chat-header">
            <div id="mcbu-chat-header-info">
                <div id="mcbu-chat-avatar">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z"/>
                    </svg>
                </div>
                <div>
                    <div id="mcbu-chat-title">Kurumsal Asistan</div>
                    <div id="mcbu-chat-subtitle">
                        <span class="status-dot"></span> Yapay Zekâ ve İnovasyon Atölyesi
                    </div>
                </div>
            </div>
            <div id="mcbu-chat-header-actions">
                <button id="mcbu-chat-clear" title="Sohbeti Temizle">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/>
                    </svg>
                </button>
                <button id="mcbu-chat-close" title="Kapat">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/>
                    </svg>
                </button>
            </div>
        </div>

        <div id="mcbu-chat-messages">
            <div class="mcbu-msg mcbu-bot">
                <div class="msg-content">
                    Hoş geldiniz. Ben MCBÜ Yapay Zekâ ve İnovasyon Atölyesi kurumsal asistanıyım.<br>
                    Atölyemiz, eğitimlerimiz veya üniversitemiz hakkındaki sorularınızda size yardımcı olabilirim.
                </div>
                <div class="msg-time">${new Date().toLocaleTimeString('tr-TR',{hour:'2-digit',minute:'2-digit'})}</div>
            </div>
        </div>



        <div id="mcbu-chat-input-area">
            <input type="text" id="mcbu-chat-input"
                   placeholder="Sorunuzu yazınız..."
                   maxlength="400"
                   autocomplete="off">
            <button id="mcbu-chat-send" title="Gönder">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/>
                </svg>
            </button>
        </div>

        <div id="mcbu-chat-footer">
            MCBÜ Yapay Zekâ ve İnovasyon Atölyesi
        </div>
    </div>`;

  const css = `
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');

    #mcbu-chat-btn {
        position: fixed; bottom: 28px; right: 28px;
        width: 58px; height: 58px; z-index: 99998; cursor: pointer;
    }
    .chat-btn-inner {
        width: 100%; height: 100%;
        background: linear-gradient(135deg, #1a3a5c 0%, #2563eb 100%);
        border-radius: 16px; display: flex; align-items: center; justify-content: center;
        color: #fff; position: relative; z-index: 2;
        box-shadow: 0 4px 20px rgba(37,99,235,0.4), 0 0 0 1px rgba(255,255,255,0.1);
        transition: all 0.3s cubic-bezier(0.16,1,0.3,1);
    }
    .chat-btn-pulse {
        position: absolute; top: 0; left: 0; width: 100%; height: 100%;
        border-radius: 16px; background: rgba(37,99,235,0.3);
        animation: pulse 2.5s ease-out infinite; z-index: 1;
    }
    @keyframes pulse {
        0% { transform: scale(1); opacity: 0.5; }
        100% { transform: scale(1.4); opacity: 0; }
    }
    #mcbu-chat-btn:hover .chat-btn-inner {
        transform: scale(1.05);
        box-shadow: 0 6px 28px rgba(37,99,235,0.5);
    }

    #mcbu-chat-window {
        position: fixed; bottom: 100px; right: 28px;
        width: 400px; height: 560px;
        background: #0c1929; border-radius: 20px;
        border: 1px solid rgba(37,99,235,0.2);
        box-shadow: 0 20px 60px rgba(0,0,0,0.6), 0 0 0 1px rgba(37,99,235,0.08);
        display: none; flex-direction: column; z-index: 99999;
        overflow: hidden; font-family: 'Inter', sans-serif;
        animation: windowOpen 0.35s cubic-bezier(0.16,1,0.3,1);
    }
    @keyframes windowOpen {
        from { opacity: 0; transform: translateY(16px) scale(0.96); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }

    #mcbu-chat-header {
        background: linear-gradient(135deg, #0f2744 0%, #1a3a5c 100%);
        padding: 14px 16px; display: flex; align-items: center;
        justify-content: space-between;
        border-bottom: 1px solid rgba(37,99,235,0.15);
    }
    #mcbu-chat-header-info { display: flex; align-items: center; gap: 10px; }
    #mcbu-chat-avatar {
        width: 40px; height: 40px;
        background: linear-gradient(135deg, #2563eb, #1d4ed8);
        border-radius: 12px; display: flex; align-items: center; justify-content: center;
        color: #fff; box-shadow: 0 3px 10px rgba(37,99,235,0.3);
    }
    #mcbu-chat-title {
        font-weight: 700; font-size: 15px; color: #fff; letter-spacing: 0.2px;
    }
    #mcbu-chat-subtitle {
        font-size: 11px; color: #94a3b8; margin-top: 1px;
        display: flex; align-items: center; gap: 5px;
    }
    .status-dot {
        width: 7px; height: 7px; background: #22c55e; border-radius: 50%;
        display: inline-block; animation: statusPulse 2s infinite;
    }
    @keyframes statusPulse {
        0%, 100% { opacity: 1; } 50% { opacity: 0.5; }
    }
    #mcbu-chat-header-actions { display: flex; gap: 6px; }
    #mcbu-chat-close, #mcbu-chat-clear {
        background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.08);
        color: #94a3b8; width: 32px; height: 32px; border-radius: 8px;
        cursor: pointer; display: flex; align-items: center; justify-content: center;
        transition: all 0.2s ease;
    }
    #mcbu-chat-close:hover, #mcbu-chat-clear:hover {
        background: rgba(255,255,255,0.1); color: #fff;
    }

    #mcbu-chat-messages {
        flex: 1; overflow-y: auto; padding: 16px; display: flex;
        flex-direction: column; gap: 12px;
        background: linear-gradient(180deg, #0a1628 0%, #0c1929 100%);
    }
    #mcbu-chat-messages::-webkit-scrollbar { width: 5px; }
    #mcbu-chat-messages::-webkit-scrollbar-track { background: transparent; }
    #mcbu-chat-messages::-webkit-scrollbar-thumb {
        background: rgba(37,99,235,0.3); border-radius: 3px;
    }

    .mcbu-msg {
        max-width: 85%; animation: msgIn 0.25s cubic-bezier(0.16,1,0.3,1);
    }
    @keyframes msgIn {
        from { opacity: 0; transform: translateY(8px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .mcbu-msg .msg-content {
        padding: 12px 16px; border-radius: 14px;
        line-height: 1.55; font-size: 13.5px;
    }
    .msg-time {
        font-size: 10px; color: #475569; margin-top: 4px; padding: 0 4px;
    }
    .mcbu-user { align-self: flex-end; }
    .mcbu-user .msg-content {
        background: linear-gradient(135deg, #2563eb, #1d4ed8);
        color: #fff; border-bottom-right-radius: 4px;
    }
    .mcbu-user .msg-time { text-align: right; }
    .mcbu-bot { align-self: flex-start; }
    .mcbu-bot .msg-content {
        background: #1a2744; color: #e2e8f0;
        border: 1px solid rgba(37,99,235,0.1);
        border-bottom-left-radius: 4px;
    }

    .mcbu-typing .msg-content {
        display: flex; align-items: center; gap: 5px; padding: 14px 18px;
    }
    .mcbu-typing .dot {
        width: 7px; height: 7px; background: #2563eb;
        border-radius: 50%; animation: typDot 1.4s infinite ease-in-out;
    }
    .mcbu-typing .dot:nth-child(2) { animation-delay: 0.2s; }
    .mcbu-typing .dot:nth-child(3) { animation-delay: 0.4s; }
    @keyframes typDot {
        0%, 60%, 100% { transform: translateY(0); opacity: 0.3; }
        30% { transform: translateY(-5px); opacity: 1; }
    }



    #mcbu-chat-input-area {
        padding: 12px 16px; background: #0e1e35;
        border-top: 1px solid rgba(37,99,235,0.1);
        display: flex; gap: 10px; align-items: center;
    }
    #mcbu-chat-input {
        flex: 1; background: #0a1628;
        border: 1px solid rgba(37,99,235,0.15); border-radius: 12px;
        padding: 12px 16px; font-size: 13.5px; font-family: 'Inter', sans-serif;
        color: #e2e8f0; outline: none; transition: all 0.2s ease;
    }
    #mcbu-chat-input::placeholder { color: #475569; }
    #mcbu-chat-input:focus {
        border-color: rgba(37,99,235,0.4);
        box-shadow: 0 0 0 3px rgba(37,99,235,0.08);
    }
    #mcbu-chat-send {
        width: 44px; height: 44px;
        background: linear-gradient(135deg, #2563eb, #1d4ed8);
        border: none; border-radius: 12px; cursor: pointer;
        display: flex; align-items: center; justify-content: center;
        color: #fff; transition: all 0.2s ease;
        box-shadow: 0 3px 12px rgba(37,99,235,0.3); flex-shrink: 0;
    }
    #mcbu-chat-send:hover:not(:disabled) { transform: scale(1.05); }
    #mcbu-chat-send:disabled { opacity: 0.4; cursor: not-allowed; }

    #mcbu-chat-footer {
        padding: 8px; text-align: center; font-size: 10px;
        color: #334155; background: #0a1628;
        border-top: 1px solid rgba(37,99,235,0.06);
        letter-spacing: 0.3px;
    }

    @media (max-width: 480px) {
        #mcbu-chat-window {
            width: calc(100vw - 16px); height: calc(100vh - 110px);
            right: 8px; bottom: 88px; border-radius: 16px;
        }
        #mcbu-chat-btn { right: 14px; bottom: 14px; width: 52px; height: 52px; }
    }
  `;

  // DOM'a ekle
  const styleEl = document.createElement("style");
  styleEl.textContent = css;
  document.head.appendChild(styleEl);
  document.body.insertAdjacentHTML("beforeend", html);

  // Elementler
  const btn = document.getElementById("mcbu-chat-btn");
  const win = document.getElementById("mcbu-chat-window");
  const closeBtn = document.getElementById("mcbu-chat-close");
  const clearBtn = document.getElementById("mcbu-chat-clear");
  const input = document.getElementById("mcbu-chat-input");
  const sendBtn = document.getElementById("mcbu-chat-send");
  const messages = document.getElementById("mcbu-chat-messages");

  const API_URL = "./chatbot/ask.php";
  let conversationHistory = [];

  // XSS koruması - güvenli metin ekleme
  function escapeHtml(text) {
    const div = document.createElement("div");
    div.textContent = text;
    return div.innerHTML;
  }

  function getTimeStr() {
    return new Date().toLocaleTimeString('tr-TR', { hour: '2-digit', minute: '2-digit' });
  }

  // Aç / Kapat
  btn.onclick = () => { win.style.display = "flex"; input.focus(); };
  closeBtn.onclick = () => { win.style.display = "none"; };

  // Sohbeti temizle
  clearBtn.onclick = () => {
    conversationHistory = [];
    messages.innerHTML = '';
    addMessage("Sohbet temizlendi. Size nasıl yardımcı olabilirim?", false);

  };

  // Mesaj ekle
  function addMessage(text, isUser) {
    const div = document.createElement("div");
    div.className = "mcbu-msg " + (isUser ? "mcbu-user" : "mcbu-bot");
    const content = document.createElement("div");
    content.className = "msg-content";
    content.innerHTML = escapeHtml(text).replace(/\n/g, "<br>");
    const time = document.createElement("div");
    time.className = "msg-time";
    time.textContent = getTimeStr();
    div.appendChild(content);
    div.appendChild(time);
    messages.appendChild(div);
    messages.scrollTop = messages.scrollHeight;
    return div;
  }

  // Yazıyor göstergesi
  function showTyping() {
    const div = document.createElement("div");
    div.className = "mcbu-msg mcbu-bot mcbu-typing";
    div.innerHTML = '<div class="msg-content"><div class="dot"></div><div class="dot"></div><div class="dot"></div></div>';
    messages.appendChild(div);
    messages.scrollTop = messages.scrollHeight;
    return div;
  }

  // Gönder
  async function sendMessage(text) {
    text = (text || input.value).trim();
    if (!text) return;

    addMessage(text, true);
    input.value = "";
    sendBtn.disabled = true;

    conversationHistory.push({ role: "user", content: text });

    const typingDiv = showTyping();

    try {
      const res = await fetch(API_URL, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ message: text, history: conversationHistory.slice(-6) }),
      });
      const data = await res.json();
      typingDiv.remove();

      if (data.error) {
        addMessage(data.error, false);
      } else {
        addMessage(data.answer, false);
        conversationHistory.push({ role: "assistant", content: data.answer });
      }
    } catch (e) {
      typingDiv.remove();
      addMessage("Bağlantı hatası oluştu. Lütfen tekrar deneyiniz.", false);
      conversationHistory.pop();
    }

    sendBtn.disabled = false;
    input.focus();
  }



  sendBtn.onclick = () => sendMessage();
  input.addEventListener("keydown", (e) => { if (e.key === "Enter") sendMessage(); });
  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape" && win.style.display === "flex") win.style.display = "none";
  });
})();
