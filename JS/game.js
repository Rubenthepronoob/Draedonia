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
    const dungeonCompletedProgress = document.getElementById("dungeon-completed-progress");
    const puzzleFeedback = document.getElementById("puzzle-feedback");
    const gameWorld = document.getElementById("game-world");

    if (!dungeonInterior || !dungeonTransition || !leaveDungeon || !puzzleArea || !gameWorld) {
        return;
    }

    const completionUrl = gameWorld.dataset.completionUrl;
    const csrfToken = gameWorld.dataset.csrfToken;
    const worldId = Number(gameWorld.dataset.worldId);
    let highestUnlockedDungeon = Number(gameWorld.dataset.highestUnlockedDungeon);
    let completedDungeonCount = Number(gameWorld.dataset.completedDungeonCount);

    const dungeons = [
        {
            number: 1,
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
            number: 2,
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
            number: 3,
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
    let answersGiven = [];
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
                answersGiven[currentPuzzle] = answer;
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

    async function showCompletion() {
        puzzleFeedback.textContent = "Saving your progress...";
        const completeButton = document.createElement("button");
        completeButton.className = "continue-button";
        completeButton.type = "button";
        completeButton.textContent = "Retry saving progress";

        try {
            const response = await fetch(completionUrl, {
                method: "POST",
                credentials: "same-origin",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-Token": csrfToken
                },
                body: JSON.stringify({
                    dungeon: activeDungeon.number,
                    worldId,
                    answers: answersGiven
                })
            });
            const result = await response.json();
            if (!response.ok) {
                throw new Error(result.error || "Unable to save dungeon progress.");
            }

            highestUnlockedDungeon = result.highestUnlockedDungeon;
            completedDungeonCount = result.completedDungeonCount;
            if (dungeonCompletedProgress) {
                dungeonCompletedProgress.textContent =
                    `Dungeons completed: ${completedDungeonCount} of ${dungeons.length}`;
            }
            dungeons.forEach((dungeon) => {
                if (dungeon.entry) {
                    dungeon.entry.hidden = dungeon.number > highestUnlockedDungeon;
                }
            });
        } catch (error) {
            puzzleFeedback.textContent = error instanceof Error
                ? `${error.message} Your completion is not saved yet.`
                : "Unable to save dungeon progress. Your completion is not saved yet.";
            puzzleArea.replaceChildren(completeButton);
            completeButton.addEventListener("click", showCompletion);
            completeButton.focus();
            return;
        }

        puzzleProgress.textContent = "All trials complete";
        puzzleFeedback.textContent = `You solved every trial and uncovered the treasure in ${activeDungeon.name}!`;
        puzzleArea.replaceChildren();
        const title = document.createElement("h2");
        title.textContent = `${activeDungeon.name} is yours`;
        const message = document.createElement("p");
        message.className = "puzzle-question";
        message.textContent = activeDungeon.number < dungeons.length
            ? `Well done, adventurer. Dungeon ${activeDungeon.number + 1} is now unlocked. Your progress is saved.`
            : "Well done, adventurer. All dungeons are complete, and your progress is saved.";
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
        answersGiven = [];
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
