(() => {
    const dungeonTitle = document.getElementById("dungeon-title");
    const dungeonLabel = document.getElementById("dungeon-label");
    const backButton = document.getElementById("navButton");
    const dungeonInterior = document.getElementById("dungeon-interior");
    const dungeonTransition = document.getElementById("dungeon-transition");
    const dungeonZoomImage = document.getElementById("dungeon-zoom-image");
    const leaveDungeon = document.getElementById("leave-dungeon");
    const puzzleArea = document.getElementById("puzzle-area");
    const puzzleProgress = document.getElementById("puzzle-progress");
    const puzzleFeedback = document.getElementById("puzzle-feedback");

    if (!dungeonInterior || !dungeonTransition || !leaveDungeon || !puzzleArea) {
        return;
    }

    const dungeons = [
        {
            entry: document.getElementById("dungeon-entry"),
            image: "../images/pixil-frame-0(1).png",
            label: "DUNGEON 1",
            name: "The haunted vault",
            puzzles: [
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
            ]
        },
        {
            entry: document.getElementById("dungeon-entry2"),
            image: "../images/pixil-frame-0(2).png",
            label: "DUNGEON 2",
            name: "The Crystal Sanctum",
            puzzles: [
                {
                    title: "The Water Keeper",
                    question: "I am full of holes, but I can still hold water. What am I?",
                    answers: ["A sponge", "A net", "A bucket"],
                    correctAnswer: "A sponge"
                },
                {
                    title: "The Two Ends",
                    question: "What has a head and a tail but no body?",
                    answers: ["A coin", "A snake", "A comet"],
                    correctAnswer: "A coin"
                },
                {
                    title: "The Fleeing Flock",
                    question: "A farmer has 17 sheep. All but 9 run away. How many remain?",
                    answers: ["8", "9", "17"],
                    correctAnswer: "9"
                }
            ]
        },
        {
            entry: document.getElementById("dungeon-entry3"),
            image: "../images/pixil-frame-0(4).png",
            label: "DUNGEON 3",
            name: "The Ember Depths",
            puzzles: [
                {
                    title: "The Molten River",
                    question: "I flow from a volcano, glow while molten, and harden into stone. What am I?",
                    answers: ["Lava", "Ash", "Steam"],
                    correctAnswer: "Lava"
                },
                {
                    title: "The Cracked Fissure",
                    question: "The fissure doubles in length each hour. It is 3 meters long now. How long will it be in 3 hours?",
                    answers: ["12 meters", "18 meters", "24 meters"],
                    correctAnswer: "24 meters"
                },
                {
                    title: "The Hungry Brazier",
                    question: "Feed me and I grow; give me water and I disappear. What am I?",
                    answers: ["A flame", "A stone", "A shadow"],
                    correctAnswer: "A flame"
                }
            ]
        }
    ];
    let activeDungeon;
    let currentPuzzle = 0;
    let transitioning = false;
    function showPuzzle() {
        const puzzle = activeDungeon.puzzles[currentPuzzle];
        puzzleProgress.textContent = `Trial ${currentPuzzle + 1} of ${activeDungeon.puzzles.length}`;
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
                const choices = answers.querySelectorAll("button");
                for (let index = 0; index < choices.length; index += 1) {
                    choices[index].disabled = true;
                }

                const nextButton = document.createElement("button");
                nextButton.className = "continue-button";
                nextButton.type = "button";
                nextButton.textContent = currentPuzzle === activeDungeon.puzzles.length - 1 ? "Claim the treasure" : "Next trial";
                nextButton.addEventListener("click", () => {
                    if (currentPuzzle === activeDungeon.puzzles.length - 1) {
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
        puzzleFeedback.textContent = `You solved every trial and uncovered the treasure in ${activeDungeon.name}!`;
        puzzleArea.replaceChildren();
        const title = document.createElement("h2");
        title.textContent = `${activeDungeon.name} is yours`;
        const message = document.createElement("p");
        message.className = "puzzle-question";
        message.textContent = "Well done, adventurer. You can return to the world whenever you are ready.";
        document.getElementById("dungeon")?.classList.add("hide");
        document.getElementById("dungeon1")?.classList.add("hide");
        document.getElementById("dungeon2")?.classList.add("hide");
        if (($(activeDungeon.name) == "The haunted vault") && (current_dungeon = 0)) {
            current_dungeon = 1;
            document.getElementById("dungeon-entry2")?.classList.remove("hide");
        } else {
            if (($(activeDungeon.name) == "The Crystal Sanctum") && (current_dungeon = 1)) {
                current_dungeon = 2;
                document.getElementById("dungeon-entry3")?.classList.remove("hide");
            } else {
                if (($(activeDungeon.name) == "The Ember Depths") && (current_dungeon = 2)) {
                    current_dungeon = 3;
                } else {
                }
            }
        }
        puzzleArea.append(title, message);
        leaveDungeon.focus();
    }

    function enterDungeon(dungeon) {
        if (transitioning) {
            return;
        }

        transitioning = true;
        activeDungeon = dungeon;
        currentPuzzle = 0;
        if (backButton) {
            backButton.hidden = true;
        }
        dungeonZoomImage.src = dungeon.image;
        dungeonTransition.hidden = false;
        dungeonTransition.focus();

        window.setTimeout(() => {
            dungeonTitle.textContent = dungeon.name;
            dungeonLabel.textContent = dungeon.label;
            dungeonInterior.hidden = false;
            dungeonInterior.setAttribute("aria-hidden", "false");
            showPuzzle();
            dungeonTransition.focus();
            dungeonTransition.classList.add("is-exiting");

            window.setTimeout(() => {
                dungeonTransition.hidden = true;
                dungeonTransition.classList.remove("is-exiting");
                transitioning = false;
                puzzleArea.querySelector("button").focus();
            }, 700);
        }, 3500);
    }

    dungeons.forEach((dungeon) => {
        dungeon.entry?.addEventListener("click", () => enterDungeon(dungeon));
    });

    leaveDungeon.addEventListener("click", () => {
        dungeonInterior.hidden = true;
        dungeonInterior.setAttribute("aria-hidden", "true");
        if (backButton) {
            backButton.hidden = false;
        }
        activeDungeon?.entry?.focus();
    });
})();
