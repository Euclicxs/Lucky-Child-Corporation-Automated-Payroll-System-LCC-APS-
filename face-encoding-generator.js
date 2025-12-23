/**
 * Face Encoding Generator
 * 
 * This Node.js script generates face encodings for employee photos
 * and stores them in the database.
 * 
 * Installation:
 * npm install face-api.js canvas axios dotenv
 * 
 * Usage:
 * node face-encoding-generator.js
 */

require('dotenv').config();
const canvas = require('canvas');
const faceapi = require('@vladmandic/face-api');
const axios = require('axios');
const fs = require('fs');
const path = require('path');

// Register canvas with face-api
faceapi.env.monkeyPatch({ Canvas: canvas.Canvas, Image: canvas.Image, ImageData: canvas.ImageData });

const DB_HOST = process.env.DB_HOST || 'localhost';
const DB_USER = process.env.DB_USER || 'root';
const DB_PASS = process.env.DB_PASS || '';
const DB_NAME = process.env.DB_NAME || 'lcc_aps_payroll';
const UPLOADS_DIR = process.env.UPLOADS_DIR || './uploads/employees/';

let mysql;

async function initializeDatabase() {
    try {
        mysql = require('mysql2/promise');
        console.log('✓ Database module loaded');
    } catch (error) {
        console.error('❌ Error: mysql2 not installed. Run: npm install mysql2');
        process.exit(1);
    }
}

async function loadModels() {
    console.log('Loading face-api models...');
    const MODEL_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.13/model/';
    
    try {
        await Promise.all([
            faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
            faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL),
            faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL)
        ]);
        console.log('✓ Models loaded successfully');
        return true;
    } catch (error) {
        console.error('❌ Error loading models:', error.message);
        return false;
    }
}

async function generateFaceEncoding(imagePath) {
    try {
        if (!fs.existsSync(imagePath)) {
            throw new Error('Image file not found');
        }

        const img = await canvas.loadImage(imagePath);
        const detections = await faceapi
            .detectAllFaces(img, new faceapi.TinyFaceDetectorOptions())
            .withFaceLandmarks()
            .withFaceDescriptors();

        if (!detections || detections.length === 0) {
            throw new Error('No face detected in image');
        }

        if (detections.length > 1) {
            throw new Error('Multiple faces detected in image');
        }

        const descriptor = detections[0].descriptor;
        return Array.from(descriptor);
    } catch (error) {
        throw new Error(`Face encoding failed: ${error.message}`);
    }
}

async function getEmployeesNeedingEncoding(connection) {
    try {
        const [rows] = await connection.execute(
            `SELECT id, employee_code, first_name, last_name, photo_path 
             FROM employees 
             WHERE photo_path IS NOT NULL AND photo_path <> '' 
             AND (face_encoding IS NULL OR face_encoding = '')
             ORDER BY created_at DESC`
        );
        return rows;
    } catch (error) {
        console.error('❌ Database error:', error.message);
        return [];
    }
}

async function updateFaceEncoding(connection, employeeId, encoding) {
    try {
        await connection.execute(
            'UPDATE employees SET face_encoding = ? WHERE id = ?',
            [JSON.stringify(encoding), employeeId]
        );
        return true;
    } catch (error) {
        console.error('❌ Update error:', error.message);
        return false;
    }
}

async function main() {
    console.log('🚀 Face Encoding Generator\n');

    await initializeDatabase();
    
    const modelsReady = await loadModels();
    if (!modelsReady) {
        process.exit(1);
    }

    let connection;
    try {
        connection = await mysql.createConnection({
            host: DB_HOST,
            user: DB_USER,
            password: DB_PASS,
            database: DB_NAME
        });
        console.log('✓ Connected to database\n');

        const employees = await getEmployeesNeedingEncoding(connection);

        if (employees.length === 0) {
            console.log('ℹ️  No employees needing face encodings found.');
            await connection.end();
            return;
        }

        console.log(`Found ${employees.length} employee(s) needing face encodings:\n`);

        let successCount = 0;
        let errorCount = 0;

        for (const emp of employees) {
            const photoPath = path.join(UPLOADS_DIR, path.basename(emp.photo_path));
            
            try {
                console.log(`Processing: ${emp.employee_code} - ${emp.first_name} ${emp.last_name}`);
                
                const encoding = await generateFaceEncoding(photoPath);
                const updated = await updateFaceEncoding(connection, emp.id, encoding);
                
                if (updated) {
                    console.log(`✓ Face encoding generated and stored\n`);
                    successCount++;
                } else {
                    console.log(`❌ Failed to store encoding\n`);
                    errorCount++;
                }
            } catch (error) {
                console.log(`❌ ${error.message}\n`);
                errorCount++;
            }
        }

        console.log('\n📊 Summary:');
        console.log(`✓ Successfully processed: ${successCount}`);
        console.log(`❌ Errors: ${errorCount}`);
        console.log(`Total: ${employees.length}`);

        await connection.end();
    } catch (error) {
        console.error('❌ Fatal error:', error.message);
        if (connection) await connection.end();
        process.exit(1);
    }
}

main();
