
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MaternalCare Assistant</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="chatbot-container">
    <div class="chatbot-header">
        <h2>♡ MaternalCare Assistant</h2>
        <p>How can we help you today?</p>
    </div>

    <div class="chatbot-messages" id="chatMessages">
        <div class="bot-message">
            Hello! Welcome to MaternalCare.
            How can I assist you? Choose a question below.
        </div>
    </div>

    <div class="chatbot-questions">
        <button onclick="sendQuestion('How do I register?')">
            How do I register?
        </button>

        <button onclick="sendQuestion('How do I book an appointment?')">
            How do I book an appointment?
        </button>

        <button onclick="sendQuestion('How do I cancel an appointment?')">
            How do I cancel an appointment?
        </button>

        <button onclick="sendQuestion('How do I find a healthcare provider?')">
            Find a healthcare provider
        </button>

        <button onclick="sendQuestion('How can I contact the clinic?')">
            Contact information
        </button>
    </div>

    <div class="chatbot-input">
        <input type="text" id="userInput"
               placeholder="Type your question...">

        <button onclick="sendMessage()">Send</button>
    </div>

    <p class="chatbot-disclaimer">
        This assistant provides general system guidance, not medical advice.
        Contact a qualified healthcare professional for medical concerns.
    </p>
</div>

<script src="js/chatbot.js"></script>

</body>
</html>
