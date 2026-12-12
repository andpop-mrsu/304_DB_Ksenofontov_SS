BEGIN TRANSACTION;

INSERT INTO users (first_name, second_name, email, gender, register_date, occupationId) VALUES
('Шахиста', 'Кочкарова', 'kochkarova@gmail.com', 'female', date('now'), (SELECT id FROM occupations WHERE occupation = 'student')),
('Иван', 'Кряжев', 'kryazhevivan@gmail.com', 'male', date('now'), (SELECT id FROM occupations WHERE occupation = 'student')),
('Сергей', 'Ксенофонтов', 'sergshevhenko22@gmail.com', 'male', date('now'), (SELECT id FROM occupations WHERE occupation = 'student')),
('Артур', 'Мадонов', 'madmadart@gmail.com', 'male', date('now'), (SELECT id FROM occupations WHERE occupation = 'student')),
('Глеб', 'Медведев', 'medvgl200@gmail.com', 'male', date('now'), (SELECT id FROM occupations WHERE occupation = 'student'));

INSERT INTO movies (title, year) VALUES 
('The Truman Show', 1998),
('Tokyo Godfathers', 2003),
('Transformers', 2007);

INSERT INTO movie_genres (movieId, genreId) VALUES 
((SELECT id FROM movies WHERE title = 'The Truman Show'), (SELECT id FROM genres WHERE genre = 'Drama')),
((SELECT id FROM movies WHERE title = 'Tokyo Godfathers'), (SELECT id FROM genres WHERE genre = 'Animation')),
((SELECT id FROM movies WHERE title = 'Transformers'), (SELECT id FROM genres WHERE genre = 'Action'));

INSERT INTO ratings (userId, movieId, rating, timestamp) VALUES 
(
    (SELECT id FROM users WHERE email = 'sergshevhenko22@gmail.com'), 
    (SELECT id FROM movies WHERE title = 'The Truman Show'), 
    5.0, 
    '2014-12-12 16:21:01'
),
(
    (SELECT id FROM users WHERE email = 'sergshevhenko22@gmail.com'), 
    (SELECT id FROM movies WHERE title = 'Transformers'), 
    4.0, 
    '2015-03-22 11:54:45'
),
(
    (SELECT id FROM users WHERE email = 'sergshevhenko22@gmail.com'), 
    (SELECT id FROM movies WHERE title = 'Tokyo Godfathers'), 
    5.0, 
    '2016-07-02 08:34:23'
);

COMMIT;
