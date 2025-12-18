<?php
// cda-functions.php
function generateCDADocument($patientId, $firstName, $lastName, $birthDate, $phone, $address, $diagnosis, $correspondence) {
    
    // Make sure session is started for $_SESSION access
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Get current date and time
    $currentDate = date('YmdHis');
    $currentDateTime = date('Y-m-d H:i:s');
    
    // Generate unique IDs
    $documentId = uniqid('CDA_', true);
    
    // Prepare patient information
    $fullName = $lastName . ' ' . $firstName;
    $formattedBirthDate = date('Ymd', strtotime($birthDate));
    
    // Get doctor ID from session
    $doctorId = $_SESSION['id'] ?? 'unknown';
    
    // Create CDA XML content
    $cdaXml = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<ClinicalDocument xmlns="urn:hl7-org:v3" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">
    <!-- CDA Header -->
    <realmCode code="TN"/>
    <typeId root="2.16.840.1.113883.1.3" extension="POCD_HD000040"/>
    <templateId root="2.16.840.1.113883.10.12.1"/>
    <templateId root="2.16.840.1.113883.10.12.2"/>
    
    <id root="{$documentId}"/>
    <code code="34133-9" codeSystem="2.16.840.1.113883.6.1" 
          codeSystemName="LOINC" displayName="Summarization of episode note"/>
    <title>Fiche Patient: {$fullName}</title>
    
    <effectiveTime value="{$currentDate}"/>
    <confidentialityCode code="N" codeSystem="2.16.840.1.113883.5.25"/>
    <languageCode code="fr-FR"/>
    
    <!-- Patient Information -->
    <recordTarget>
        <patientRole>
            <id extension="{$patientId}" root="2.16.840.1.113883.19"/>
            <patient>
                <name>
                    <given>{$firstName}</given>
                    <family>{$lastName}</family>
                </name>
                <administrativeGenderCode code="U" codeSystem="2.16.840.1.113883.5.1"/>
                <birthTime value="{$formattedBirthDate}"/>
                <telecom value="tel:{$phone}" use="HP"/>
                <addr use="HP">
                    <streetAddressLine>{$address}</streetAddressLine>
                </addr>
            </patient>
            <providerOrganization>
                <id root="2.16.840.1.113883.19.5"/>
                <name>Centre Médical</name>
                <telecom value="tel:+21612345678"/>
                <addr>
                    <streetAddressLine>Adresse du Centre Médical</streetAddressLine>
                    <city>Tunis</city>
                    <postalCode>1000</postalCode>
                    <country>Tunisie</country>
                </addr>
            </providerOrganization>
        </patientRole>
    </recordTarget>
    
    <!-- Author (Doctor) -->
    <author>
        <time value="{$currentDate}"/>
        <assignedAuthor>
            <id root="2.16.840.1.113883.19.5" extension="MED_{$doctorId}"/>
            <assignedPerson>
                <name>Médecin Traitant</name>
            </assignedPerson>
        </assignedAuthor>
    </author>
    
    <!-- Custodian -->
    <custodian>
        <assignedCustodian>
            <representedCustodianOrganization>
                <id root="2.16.840.1.113883.19.5"/>
                <name>Centre Médical</name>
            </representedCustodianOrganization>
        </assignedCustodian>
    </custodian>
    
    <!-- Document Body -->
    <component>
        <structuredBody>
            <!-- Patient Demographics Section -->
            <component>
                <section>
                    <templateId root="2.16.840.1.113883.10.20.1.2"/>
                    <code code="29762-2" codeSystem="2.16.840.1.113883.6.1" 
                          displayName="Patient Demographics"/>
                    <title>Informations Démographiques</title>
                    <text>
                        <list>
                            <item>Nom Complet: {$fullName}</item>
                            <item>Date de Naissance: {$birthDate}</item>
                            <item>Téléphone: {$phone}</item>
                            <item>Adresse: {$address}</item>
                            <item>ID Patient: {$patientId}</item>
                            <item>Date de Création: {$currentDateTime}</item>
                        </list>
                    </text>
                </section>
            </component>
            
            <!-- Diagnosis Section -->
            <component>
                <section>
                    <templateId root="2.16.840.1.113883.10.20.1.16"/>
                    <code code="29548-5" codeSystem="2.16.840.1.113883.6.1" 
                          displayName="Diagnosis"/>
                    <title>Diagnostic</title>
                    <text>
                        {$diagnosis}
                    </text>
                </section>
            </component>
            
            <!-- Correspondence Section -->
            <component>
                <section>
                    <templateId root="2.16.840.1.113883.10.20.1.9"/>
                    <code code="11488-4" codeSystem="2.16.840.1.113883.6.1" 
                          displayName="Consultation Note"/>
                    <title>Correspondance</title>
                    <text>
                        {$correspondence}
                    </text>
                </section>
            </component>
        </structuredBody>
    </component>
</ClinicalDocument>
XML;
    
    // Save CDA document
    $cdaDir = "data/patients/cda/" . $patientId . "/";
    $cdaFilename = "patient_" . $patientId . "_" . date('Ymd_His') . ".xml";
    $cdaFilePath = $cdaDir . $cdaFilename;
    
    // Ensure directory exists
    if (!is_dir($cdaDir)) {
        mkdir($cdaDir, 0777, true);
    }
    
    // Save XML file
    file_put_contents($cdaFilePath, $cdaXml);
    
    // Create metadata JSON
    $metadata = [
        'metadata' => [
            'patientId' => $patientId,
            'documentId' => $documentId,
            'generationDate' => $currentDateTime,
            'format' => 'CDA R2',
            'language' => 'fr-FR'
        ],
        'patient' => [
            'fullName' => $fullName,
            'firstName' => $firstName,
            'lastName' => $lastName,
            'birthDate' => $birthDate,
            'phone' => $phone,
            'address' => $address
        ],
        'clinical' => [
            'diagnosis' => $diagnosis,
            'correspondence' => $correspondence
        ],
        'fileInfo' => [
            'xmlFile' => $cdaFilename,
            'path' => $cdaFilePath,
            'size' => filesize($cdaFilePath)
        ]
    ];
    
    $jsonFilePath = $cdaDir . "metadata_" . $patientId . ".json";
    file_put_contents($jsonFilePath, json_encode($metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    
    // Return the results
    return [
        'xml_path' => $cdaFilePath,
        'json_path' => $jsonFilePath,
        'document_id' => $documentId,
        'metadata' => $metadata
    ];
}