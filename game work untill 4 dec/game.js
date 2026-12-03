addEventListener("load", function() {
    const dungeonEntry = document.getElementById("dungeon-entry");
    const dungeonInterior = document.getElementById("dungeon-interior");
    const leaveDungeon = document.getElementById("leave-dungeon");
    const puzzleArea = document.getElementById("puzzle-area");
    const puzzleProgress = document.getElementById("puzzle-progress");
    const puzzleFeedback = document.getElementById("puzzle-feedback");
    const puzzles = [
        {
            title: "The Trail",
            question: "The more you take, the more you leave behind. What are they?",
            answers: ["Footsteps", "Coins", "Candles"],
            correctAnswer: "Footsteps"
        },
        {
            title: "The Echoing Stones",
            question: "Complete the sequence: 1, 1, 2, 3, 5, 8, 13, 21,...",
            answers: ["30", "32", "34"],
            correctAnswer: "34"
        },
        {
            title: "The Silent Keys",
            question: "I have many keys but open no locks. What am I?",
            answers: ["A map", "A piano", "A chest"],
            correctAnswer: "A piano"
        }
    ];
    let currentPuzzle = 0;

    function showPuzzle() {
        const puzzle = puzzles[currentPuzzle];
        puzzleProgress.textContent = `Trial ${currentPuzzle + 1} of ${puzzles.length}`;
        puzzleFeedback.textContent = "";
        puzzleArea.replaceChildren();

        const title = document.createElement("h2");
        title.textContent = puzzle.title;
        const question = document.createElement("p");
        question.className = "puzzle-question";
        question.textContent = puzzle.question;
        const answers = document.createElement("div");
        answers.className = "puzzle-answers";

        puzzle.answers.forEach((answer) => {
            const button = document.createElement("button");
            button.className = "answer-button";
            button.type = "button";
            button.textContent = answer;
            button.addEventListener("click", () => {
                if (answer !== puzzle.correctAnswer) {
                    puzzleFeedback.textContent = "That answer does not seem right. Try another one.";
                    return;
                }

                puzzleFeedback.textContent = "Correct! The way forward is open.";
                answers.querySelectorAll("button").forEach((choice) => {
                    choice.disabled = true;
                });

                const nextButton = document.createElement("button");
                nextButton.className = "continue-button";
                nextButton.type = "button";
                nextButton.textContent = currentPuzzle === puzzles.length - 1 ? "Claim the treasure" : "Next trial";
                nextButton.addEventListener("click", () => {
                    if (currentPuzzle === puzzles.length - 1) {
                        showCompletion();
                        return;
                    }

                    currentPuzzle += 1;
                    showPuzzle();
                });
                puzzleArea.append(nextButton);
                nextButton.focus();
            });
            answers.append(button);
        });

        puzzleArea.append(title, question, answers);
        puzzleArea.querySelector("button").focus();
    }

    function showCompletion() {
        puzzleProgress.textContent = "All trials complete";
        puzzleFeedback.textContent = "You solved every trial and uncovered the vault's treasure!";
        puzzleArea.replaceChildren();
        const title = document.createElement("h2");
        title.textContent = "The vault is yours";
        const message = document.createElement("p");
        message.className = "puzzle-question";
        message.textContent = "Well done, adventurer. You can return to the world whenever you are ready.";
        puzzleArea.append(title, message);
        leaveDungeon.focus();
    }

    dungeonEntry.addEventListener("click", () => {
        dungeonInterior.hidden = false;
        dungeonInterior.setAttribute("aria-hidden", "false");
        currentPuzzle = 0;
        showPuzzle();
    });

    leaveDungeon.addEventListener("click", () => {
        dungeonInterior.hidden = true;
        dungeonInterior.setAttribute("aria-hidden", "true");
        dungeonEntry.focus();
    });
});
