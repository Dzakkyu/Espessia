#include <Arduino.h>
#include <WiFi.h>
#include <HTTPClient.h>
#include <ArduinoJson.h>
#include <DHT.h>

const char* WIFI_SSID = "NAMA_WIFI";
const char* WIFI_PASSWORD = "PASSWORD_WIFI";

const char* BASE_URL = "http://192.168.18.39:8000";
const char* DEVICE_TOKEN = "ISI_BEARER_TOKEN";

#define DHT_PIN 4
#define DHT_TYPE DHT22
#define RELAY_PIN 26

#define RELAY_ACTIVE_LOW true
#define TELEMETRY_INTERVAL_MS 10000
#define COMMAND_INTERVAL_MS 3000
#define WIFI_TIMEOUT_MS 15000

DHT dht(DHT_PIN, DHT_TYPE);

float targetTemperature = -12.0;
float hysteresis = 1.5;

bool peltierManualControl = false;
bool peltierRequested = false;
bool peltierActive = false;

unsigned long lastTelemetry = 0;
unsigned long lastCommandPoll = 0;

void configureBearer(HTTPClient& http) {
  http.setTimeout(5000);
  http.addHeader("Content-Type", "application/json");
  http.addHeader("Accept", "application/json");
  http.addHeader(
    "Authorization",
    String("Bearer ") + DEVICE_TOKEN
  );
}

void setPeltier(bool active) {
  peltierActive = active;

  if (RELAY_ACTIVE_LOW) {
    digitalWrite(RELAY_PIN, active ? LOW : HIGH);
  } else {
    digitalWrite(RELAY_PIN, active ? HIGH : LOW);
  }

  Serial.printf("Peltier %s\n", active ? "AKTIF" : "MATI");
}

void connectWiFi() {
  if (WiFi.status() == WL_CONNECTED) {
    return;
  }

  WiFi.mode(WIFI_STA);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);

  unsigned long startedAt = millis();
  Serial.print("Menghubungkan WiFi");

  while (WiFi.status() != WL_CONNECTED &&
         millis() - startedAt < WIFI_TIMEOUT_MS) {
    Serial.print(".");
    delay(500);
  }

  Serial.println();

  if (WiFi.status() == WL_CONNECTED) {
    Serial.print("Terhubung. IP: ");
    Serial.println(WiFi.localIP());
  } else {
    Serial.println("WiFi belum terhubung.");
  }
}

void updateAutomaticPeltier(float temperature) {
  if (peltierManualControl) {
    setPeltier(peltierRequested);
    return;
  }

  if (temperature >= targetTemperature + hysteresis) {
    setPeltier(true);
  } else if (temperature <= targetTemperature - hysteresis) {
    setPeltier(false);
  }
}

void sendTelemetry() {
  if (WiFi.status() != WL_CONNECTED) {
    return;
  }

  float temperature = dht.readTemperature();
  float humidity = dht.readHumidity();

  if (isnan(temperature) || isnan(humidity)) {
    Serial.println("Pembacaan DHT22 gagal.");
    return;
  }

  updateAutomaticPeltier(temperature);

  JsonDocument payload;
  payload["temperature"] = round(temperature * 10.0) / 10.0;
  payload["humidity"] = round(humidity * 10.0) / 10.0;
  payload["voltage"] = nullptr;
  payload["current"] = nullptr;
  payload["peltier_state"] = peltierActive;
  payload["firmware_version"] = "1.0.0-dht22-peltier";

  String body;
  serializeJson(payload, body);

  HTTPClient http;
  http.begin(String(BASE_URL) + "/api/iot/telemetry");
  configureBearer(http);

  int httpCode = http.POST(body);

  Serial.printf("Telemetry HTTP: %d\n", httpCode);

  if (httpCode == 200) {
    String response = http.getString();
    JsonDocument responseJson;

    if (!deserializeJson(responseJson, response)) {
      targetTemperature =
        responseJson["target_temperature"] | targetTemperature;
      hysteresis =
        responseJson["hysteresis"] | hysteresis;

      Serial.printf(
        "Target=%.1fC Hysteresis=%.1fC\n",
        targetTemperature,
        hysteresis
      );
    }
  }

  http.end();
}

bool acknowledgeCommand(long commandId, const char* status) {
  if (WiFi.status() != WL_CONNECTED) {
    return false;
  }

  HTTPClient http;
  http.begin(
    String(BASE_URL) +
    "/api/iot/commands/" +
    String(commandId) +
    "/ack"
  );
  configureBearer(http);

  JsonDocument payload;
  payload["status"] = status;

  String body;
  serializeJson(payload, body);

  int httpCode = http.POST(body);
  http.end();

  Serial.printf(
    "ACK command %ld: %s HTTP %d\n",
    commandId,
    status,
    httpCode
  );

  return httpCode == 200;
}

void executeCommand(JsonObject command) {
  long commandId = command["id"] | 0;
  const char* action = command["action"] | "";

  if (commandId == 0) {
    return;
  }

  if (strcmp(action, "set_peltier") == 0) {
    bool enabled = command["payload"]["enabled"] | false;
    peltierManualControl = true;
    peltierRequested = enabled;
    setPeltier(enabled);
    acknowledgeCommand(commandId, "executed");
    return;
  }

  if (strcmp(action, "set_target") == 0) {
    targetTemperature =
      command["payload"]["target_temperature"] |
      targetTemperature;

    peltierManualControl = false;
    acknowledgeCommand(commandId, "executed");
    return;
  }

  if (strcmp(action, "restart") == 0) {
    acknowledgeCommand(commandId, "executed");
    delay(500);
    ESP.restart();
    return;
  }

  acknowledgeCommand(commandId, "failed");
}

void pollCommands() {
  if (WiFi.status() != WL_CONNECTED) {
    return;
  }

  HTTPClient http;
  http.begin(String(BASE_URL) + "/api/iot/commands/pending");
  configureBearer(http);

  int httpCode = http.GET();

  if (httpCode != 200) {
    http.end();
    return;
  }

  String response = http.getString();
  http.end();

  JsonDocument document;

  if (deserializeJson(document, response)) {
    Serial.printf("Command poll HTTP: %d\n", httpCode);
    return;
  }

  JsonArray commands = document["commands"].as<JsonArray>();

  for (JsonObject command : commands) {
    executeCommand(command);
  }
}

void setup() {
  Serial.begin(115200);

  pinMode(RELAY_PIN, OUTPUT);

  if (RELAY_ACTIVE_LOW) {
    digitalWrite(RELAY_PIN, HIGH);
  } else {
    digitalWrite(RELAY_PIN, LOW);
  }

  dht.begin();
  connectWiFi();

  Serial.print("MAC Address: ");
  Serial.println(WiFi.macAddress());
}

void loop() {
  connectWiFi();

  unsigned long now = millis();

  if (now - lastTelemetry >= TELEMETRY_INTERVAL_MS) {
    lastTelemetry = now;
    sendTelemetry();
  }

  if (now - lastCommandPoll >= COMMAND_INTERVAL_MS) {
    lastCommandPoll = now;
    pollCommands();
  }

  delay(100);
}
