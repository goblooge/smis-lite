/**WS   local server connector */
class WebSocketClient {
    constructor(url) {
        this.url = url;
        this.socket = null;
        this.reconnectAttempts = 0;
        this.maxReconnectAttempts = 5;
        this.functionStack = {};
        this.notificationStack = {};
        this.defaultNotificationHandler = null;
        this.transription = null;
        this.infoHandler = null;
        this.isConnected = false; // <-- Add this variable
        this.talkedFunction = null;
    }
    setInfoHandler(callback) {
        this.infoHandler = callback;
    }
    setTalkedFunction(callback) {
        this.talkedFunction = callback;
    }
    setTranscription(callback) {
        this.transription = callback;
    }

    setDefaultNotificationHandler(callback) {
        this.defaultNotificationHandler = callback;
    }

    registerFunction(id, fn) {
        console.log("Register :  " + id);
        // Register the function directly, replacing any previous function for the same id
        this.functionStack[id] = fn;
    }

    clearFunction(md5id) {
        console.log("clear By :  " + md5id);
        if (md5id && this.functionStack[md5id]) {
            delete this.functionStack[md5id];
        } else if (!md5id) {
            this.functionStack = {};
        }
    }

    callFunctionStack(id, ...args) {
        console.warn("Searching function : " + id);
        if (this.functionStack[id]) {
            const fn = this.functionStack[id];
            if (typeof fn === 'function') {
                // Remove the function after it's been called
                delete this.functionStack[id];
                fn(...args);
            }
        } else {
            console.warn("Function Stack Not Found or cleared : " + id);
        }
    }

    registerNotification(id, fn) {
        console.log("Register Notification : " + id);
        // Store only one function for each id, replacing any previous function
        this.notificationStack[id] = fn;
    }

    callNotification(id, ...args) {
        if (this.notificationStack[id]) {
            const fn = this.notificationStack[id];
            if (typeof fn === 'function') {
                // Optionally remove the function after calling it
                fn(...args);
            }
        } else {
            console.log("Notification Reaction Not Found : " + id);
        }
    }

    isSocketConnected() {
        return this.isConnected;
    }

    onWsConnected() {
        onLocalWSConnectionStart();
    }

    connect() {
        // Create a new WebSocket connection
        this.socket = new WebSocket(this.url);

        // Connection opened
        this.socket.addEventListener('open', (event) => {
            console.log('WebSocket connection established');
            this.reconnectAttempts = 0; // Reset reconnect attempts on successful connection
            this.isConnected = true; // <-- Set to true on connect
            this.onWsConnected();
        });

        // Listen for messages
        this.socket.addEventListener('message', (event) => {
            this.isConnected = true; // <-- Set to true on connect
            console.log('Message from server:', event.data);
            this.handleMessage(event.data);
        });

        // Connection closed
        this.socket.addEventListener('close', (event) => {
            console.log('WebSocket connection closed');
            onLocalWSConnectionClosed(event);
            this.reconnect();
        });

        // Error handling
        this.socket.addEventListener('error', (error) => {
            console.error('WebSocket error:', error);
            this.isConnected = false; // <-- Set to false on error
        });
    }

    // Send a message to the server
    send(message) {
        if (this.socket && this.socket.readyState === WS_OPEN) {
            this.socket.send(message);
        } else {
            console.warn('WebSocket is not open. Cannot send message.');
        }
    }

    sendURL(message, func) {
        if (this.socket && this.socket.readyState === WS_OPEN) {
            let json = this.urlParamsToJson(message);
            json.md5id = this.generateUniqueId(message);
            json.command = "md5id";
            this.registerFunction(json.md5id, func);
            this.socket.send(JSON.stringify(json));
        } else if (this.socket && this.isConnected) {
            console.warn('WebSocket connected but not in open state : (' + this.socket.readyState + " vs " + WS_OPEN + ") sending of (" + message + ")");
        } else {
            console.warn('WebSocket is not open and NULL. Cannot send message.sending of (' + message + ')');
        }
    }

    // Handle incoming messages (customize as needed)
    handleMessage(message) {
        // Parse and process incoming messages
        try {
            const json = JSON.parse(message);
            // Add your message handling logic here
            console.log('Parsed message:', json);
            if (json.response == "connect") {
                var obj = {
                    command: "identify",
                    id: "web"
                };
                this.socket.send(JSON.stringify(obj));
            } else if (json.response == "md5id") {
                this.callFunctionStack(json.md5id, message);
            } else if (json.response == "ai-answered") {
                if(typeof this.defaultNotificationHandler === 'function'){
                    this.defaultNotificationHandler(json.message);
                }
                this.callNotification(MD5(json.message), json.message);
            } else if (json.response == "ai-asking") {
                this.callFunctionStack(json.code, json.message);
            } else if (json.response == "ai-talked") {
                if(typeof this.talkedFunction !== 'function'){
                    console.log("No Talked Function : " + json);
                    return;
                }else{
                    this.talkedFunction(json.message);
                }
            } else if (json.response == "ai-transcripted") {
                if (typeof this.transription == 'function') {
                    this.transription(json.message);
                } else {
                    console.log("No Transctiontion : " + json);
                }
            } else if (json.response == "info") {
                if (typeof this.infoHandler == 'function') {
                    this.infoHandler(json.message);
                } else {
                    console.log("No Info Handler : " + json);
                }
            }
        } catch (error) {
            console.error('Error parsing message:', error);
        }
    }

    generateUniqueId(message) {
        const now = Date.now(); // current timestamp in milliseconds
        const rand = Math.floor(Math.random() * 1e9); // random number up to 9 digits
        return MD5(now.toString(36) + rand.toString(36) + message);
    }

    /**
     * Convert a URL with GET parameters to a JSON object of parameters only.
     * @param {string} url - The URL string.
     * @returns {object} - JSON object with key-value pairs of parameters.
     */
    urlParamsToJson(url) {
        let params = {};
        let queryString = url.split('?')[1];
        if (!queryString) return params;
        queryString.split('&').forEach(function (part) {
            let [key, value] = part.split('=');
            if (key) params[decodeURIComponent(key)] = decodeURIComponent(value || '');
        });
        return params;
    }

    // Reconnection logic
    reconnect() {
        if (this.reconnectAttempts < this.maxReconnectAttempts) {
            this.reconnectAttempts++;
            const delay = Math.pow(2, this.reconnectAttempts) * 1000; // Exponential backoff
            console.log(`Attempting to reconnect in ${delay / 1000} seconds...`);
            setTimeout(() => {
                console.log('Reconnecting...');
                this.connect();
            }, delay);
        } else {
            console.error('Max reconnection attempts reached.... try reset ' + ((new Date).toLocaleString()));
            //smis_reload();
            this.reconnectAttempts = 0;
            this.reconnect();
        }
    }

    // Close the connection
    close() {
        if (this.socket) {
            this.socket.close();
        }
    }
}