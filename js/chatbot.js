
function sendQuestion(question) {
    document.getElementById("userInput").value = question;
    sendMessage();
}

function sendMessage() {
    const input = document.getElementById("userInput");
    const messages = document.getElementById("chatMessages");

    const question = input.value.trim();

    if (question === "") {
        return;
    }

    // Display user's message
    const userMessage = document.createElement("div");
    userMessage.className = "user-message";
    userMessage.textContent = question;
    messages.appendChild(userMessage);

    // Get chatbot response
    const answer = getBotResponse(question);

    // Display chatbot response
    const botMessage = document.createElement("div");
    botMessage.className = "bot-message";
    botMessage.textContent = answer;
    messages.appendChild(botMessage);

    input.value = "";
    messages.scrollTop = messages.scrollHeight;
}

function getBotResponse(question) {
    const text = question.toLowerCase();

    if (text.includes("register") || text.includes("sign up")) {
        return "To register, open the MaternalCare homepage and click Register. Fill in your details and submit the form.";
    }

    if (text.includes("book") || text.includes("appointment")) {
        return "To book an appointment, log in to your patient account, open Book Appointment, select a healthcare provider, choose your preferred date and time, and submit.";
    }

    if (text.includes("cancel")) {
        return "Log in to your patient account, open My Appointments, find your pending appointment and select Cancel if cancellation is available.";
    }

    if (text.includes("provider") || text.includes("doctor") || text.includes("nurse")) {
        return "You can view available healthcare providers by opening the Providers page from your MaternalCare account.";
    }

    if (text.includes("contact") || text.includes("phone") || text.includes("email")) {
        return "Please contact your healthcare facility directly for its phone number and email address.";
    }

    if (text.includes("hello") || text.includes("hi")) {
        return "Hello! Welcome to MaternalCare. How can I help you today?";
    }

    if (text.includes("thank")) {
        return "You're welcome! Thank you for using MaternalCare.";
    }

    return "I'm sorry, I don't have an answer for that yet. Please contact a qualified healthcare professional for medical concerns, or ask me about registration, appointments or providers.";
}

// Allow Enter key to send a message
document.getElementById("userInput").addEventListener("keydown", function(event) {
    if (event.key === "Enter") {
        sendMessage();
    }
});
