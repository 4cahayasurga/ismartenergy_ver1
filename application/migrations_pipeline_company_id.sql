SET XACT_ABORT ON;
BEGIN TRANSACTION;
IF COL_LENGTH('dbo.PipelineSppCapture','BusinessEntityID') IS NULL
 ALTER TABLE dbo.PipelineSppCapture ADD BusinessEntityID int NULL REFERENCES dbo.JbtBusinessEntity(BusinessEntityID);
IF COL_LENGTH('dbo.PipelineCompany','BusinessEntityID') IS NULL
 ALTER TABLE dbo.PipelineCompany ADD BusinessEntityID int NULL REFERENCES dbo.JbtBusinessEntity(BusinessEntityID);
COMMIT;
